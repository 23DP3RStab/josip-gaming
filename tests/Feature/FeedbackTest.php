<?php

use App\Models\Conversation;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Models\UserFeedback;
use Inertia\Testing\AssertableInertia as Assert;

test('match-gated teammate feedback applies tier-weighted deltas and restricts low-trust negative ratings', function () {
    $trusted = User::factory()->create(['reputation_score' => 85]);
    $good = User::factory()->create(['reputation_score' => 55]);
    $cautious = User::factory()->create(['reputation_score' => 35]);
    $lowTrust = User::factory()->create(['reputation_score' => 15]);
    $target = User::factory()->create(['reputation_score' => 50]);

    $lobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(12),
    ]);
    $lobby->users()->attach([$trusted->id, $good->id, $cautious->id, $lowTrust->id, $target->id]);

    // Trusted (+3)
    $this->actingAs($trusted)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $lobby->id,
        'rating' => 1,
        'tags' => ['good_comms', 'team_player'],
    ])->assertRedirect();
    expect($target->fresh()->reputation_score)->toBe(53);

    // Good standing (-2)
    $this->actingAs($good)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $lobby->id,
        'rating' => -1,
        'tags' => ['bad_comms'],
    ])->assertRedirect();
    expect($target->fresh()->reputation_score)->toBe(51);

    // Cautious (+1)
    $this->actingAs($cautious)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $lobby->id,
        'rating' => 1,
        'tags' => ['friendly'],
    ])->assertRedirect();
    expect($target->fresh()->reputation_score)->toBe(52);

    // Low Trust CANNOT give negative feedback
    $this->actingAs($lowTrust)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $lobby->id,
        'rating' => -1,
        'tags' => ['toxic'],
    ])->assertSessionHasErrors('rating');
    expect($target->fresh()->reputation_score)->toBe(52);

    // Low Trust CAN give positive feedback (+1)
    $this->actingAs($lowTrust)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $lobby->id,
        'rating' => 1,
        'tags' => ['skilled'],
    ])->assertRedirect();
    expect($target->fresh()->reputation_score)->toBe(53);
});

test('editing feedback in the same conversation cleanly reverses prior delta without double counting', function () {
    $giver = User::factory()->create(['reputation_score' => 80]); // Trusted: ±3
    $target = User::factory()->create(['reputation_score' => 50]);

    $group = Conversation::create([
        'type' => Conversation::TYPE_GROUP,
        'game_name' => 'CS2 Squad',
        'status' => Conversation::STATUS_ACTIVE,
    ]);
    $group->users()->attach([$giver->id, $target->id]);

    $this->actingAs($giver)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $group->id,
        'rating' => 1,
        'tags' => ['good_comms'],
    ])->assertRedirect();

    expect($target->fresh()->reputation_score)->toBe(53);
    expect(UserFeedback::count())->toBe(1);

    // Flip from +3 to -3 -> net delta = -6 -> final score 47
    $this->actingAs($giver)->post(route('feedback.store'), [
        'recipient_id' => $target->id,
        'conversation_id' => $group->id,
        'rating' => -1,
        'tags' => ['afk_griefing'],
    ])->assertRedirect();

    expect($target->fresh()->reputation_score)->toBe(47);
    expect(UserFeedback::count())->toBe(1);
    $this->assertDatabaseHas('reputation_events', [
        'user_id' => $target->id,
        'type' => ReputationEvent::TYPE_FEEDBACK_UPDATED,
        'delta' => -6,
        'score_after' => 47,
    ]);
});

test('feedback enforces match gating, tag sentiment matching, and 7-day per-target cooldown', function () {
    $alice = User::factory()->create(['reputation_score' => 60]);
    $bob = User::factory()->create(['reputation_score' => 50]);
    $outsider = User::factory()->create(['reputation_score' => 60]);

    $privateChat = Conversation::create(['type' => Conversation::TYPE_PRIVATE, 'status' => Conversation::STATUS_ACTIVE]);
    $privateChat->users()->attach([$alice->id, $bob->id]);

    $lobby1 = Conversation::create(['type' => Conversation::TYPE_LOBBY, 'game_name' => 'CS2', 'status' => Conversation::STATUS_ACTIVE]);
    $lobby1->users()->attach([$alice->id, $bob->id]);

    $lobby2 = Conversation::create(['type' => Conversation::TYPE_LOBBY, 'game_name' => 'CS2', 'status' => Conversation::STATUS_ACTIVE]);
    $lobby2->users()->attach([$alice->id, $bob->id]);

    // Private chat rejected
    $this->actingAs($alice)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $privateChat->id,
        'rating' => 1,
    ])->assertSessionHasErrors('conversation_id');

    // Outsider not in lobby1 rejected
    $this->actingAs($outsider)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby1->id,
        'rating' => 1,
    ])->assertSessionHasErrors('conversation_id');

    // Mismatched negative tag on positive rating rejected
    $this->actingAs($alice)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby1->id,
        'rating' => 1,
        'tags' => ['toxic'],
    ])->assertSessionHasErrors('tags.0');

    // Valid rating in lobby1 succeeds
    $this->actingAs($alice)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby1->id,
        'rating' => 1,
        'tags' => ['team_player'],
    ])->assertRedirect();

    // New rating for same target in lobby2 blocked by 7-day cooldown
    $this->actingAs($alice)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby2->id,
        'rating' => 1,
    ])->assertSessionHasErrors('recipient_id');

    // After 8 days, rating in lobby2 succeeds
    $this->travel(8)->days();
    $this->actingAs($alice)->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby2->id,
        'rating' => 1,
    ])->assertRedirect();
    $this->travelBack();

    expect(UserFeedback::count())->toBe(2);
});

test('received feedback is anonymous on player dashboard but fully attributed in admin user history', function () {
    $admin = User::factory()->admin()->create();
    $giver = User::factory()->create(['name' => 'SecretVoter', 'reputation_score' => 80]);
    $recipient = User::factory()->create(['reputation_score' => 50]);

    $lobby = Conversation::create(['type' => Conversation::TYPE_LOBBY, 'game_name' => 'Dota 2', 'status' => Conversation::STATUS_ACTIVE]);
    $lobby->users()->attach([$giver->id, $recipient->id]);

    $this->actingAs($giver)->post(route('feedback.store'), [
        'recipient_id' => $recipient->id,
        'conversation_id' => $lobby->id,
        'rating' => 1,
        'tags' => ['shotcaller', 'friendly'],
        'comment' => 'Great calls all game',
    ])->assertRedirect();

    // Player dashboard sees summary + anonymized reputation event (no actor field)
    $this->actingAs($recipient)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('feedbackSummary.positive_count', 1)
            ->where('feedbackSummary.total_count', 1)
            ->has('feedbackSummary.top_tags', 2)
            ->missing('recentReputationEvents.0.actor')
        );

    // Admin user history sees exact giver attribution and private comment
    $this->actingAs($admin)
        ->get(route('admin.users.show', $recipient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('feedbackSummary.positive_count', 1)
            ->has('feedbackReceived', 1)
            ->where('feedbackReceived.0.other_user.name', 'SecretVoter')
            ->where('feedbackReceived.0.comment', 'Great calls all game')
        );
});

test('pending feedback prompt triggers after 1 hour for active and recently expired lobbies and respects DND, cooldowns, and 48h cap', function () {
    $alice = User::factory()->create(['reputation_score' => 60, 'status' => User::STATUS_ONLINE]);
    $bob = User::factory()->create(['reputation_score' => 50]);
    $charlie = User::factory()->create(['reputation_score' => 50]);

    $lobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(12),
    ]);
    $lobby->users()->attach([$alice->id, $bob->id, $charlie->id]);

    // Too early (0m and 59m) -> no prompt
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $lobby->forceFill(['created_at' => now()->subMinutes(59)])->save();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    // Past 60 minutes -> prompt shows both teammates
    $lobby->forceFill(['created_at' => now()->subMinutes(65)])->save();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.pendingFeedbackPrompt.conversation_id', $lobby->id)
            ->where('auth.pendingFeedbackPrompt.is_expired', false)
            ->has('auth.pendingFeedbackPrompt.teammates', 2)
        );

    // DND suppresses the automatic prompt
    $alice->update(['status' => User::STATUS_DND]);
    $this->actingAs($alice->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $alice->update(['status' => User::STATUS_ONLINE]);

    // Rating Bob manually removes him from the pending prompt, leaving only Charlie
    $this->actingAs($alice->fresh())->post(route('feedback.store'), [
        'recipient_id' => $bob->id,
        'conversation_id' => $lobby->id,
        'rating' => 1,
    ])->assertRedirect();

    $this->actingAs($alice->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.pendingFeedbackPrompt.conversation_id', $lobby->id)
            ->has('auth.pendingFeedbackPrompt.teammates', 1)
            ->where('auth.pendingFeedbackPrompt.teammates.0.id', $charlie->id)
        );

    // If Charlie is on 7-day cooldown from an earlier match, 0 eligible teammates remain -> null
    UserFeedback::create([
        'giver_id' => $alice->id,
        'recipient_id' => $charlie->id,
        'conversation_id' => null,
        'rating' => 1,
        'weight' => 2,
        'created_at' => now()->subDays(2),
    ]);

    $this->actingAs($alice->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    // Recently expired lobby (20h old) still triggers prompt
    $dave = User::factory()->create(['reputation_score' => 50]);
    $expiredLobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'CS2',
        'status' => Conversation::STATUS_EXPIRED,
        'expires_at' => now()->subHours(8),
    ]);
    $expiredLobby->forceFill(['created_at' => now()->subHours(20)])->save();
    $expiredLobby->users()->attach([$alice->id, $dave->id]);

    $this->actingAs($alice->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.pendingFeedbackPrompt.conversation_id', $expiredLobby->id)
            ->where('auth.pendingFeedbackPrompt.is_expired', true)
            ->has('auth.pendingFeedbackPrompt.teammates', 1)
        );

    // Older than 48 hours -> no longer prompted
    $expiredLobby->forceFill(['created_at' => now()->subHours(50)])->save();
    $this->actingAs($alice->fresh())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));
});

test('feedback prompt snooze hides for 1 hour and dismiss hides permanently in database', function () {
    $alice = User::factory()->create(['reputation_score' => 60]);
    $bob = User::factory()->create(['reputation_score' => 50]);
    $outsider = User::factory()->create(['reputation_score' => 60]);

    $lobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(10),
    ]);
    $lobby->forceFill(['created_at' => now()->subMinutes(70)])->save();
    $lobby->users()->attach([$alice->id, $bob->id]);

    // Outsider cannot snooze or dismiss
    $this->actingAs($outsider)->post(route('feedback.prompts.snooze', $lobby))->assertForbidden();
    $this->actingAs($outsider)->post(route('feedback.prompts.dismiss', $lobby))->assertForbidden();

    // Snooze hides prompt for 60 minutes
    $this->actingAs($alice)->post(route('feedback.prompts.snooze', $lobby))->assertRedirect();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $this->travel(59)->minutes();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $this->travel(2)->minutes();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.pendingFeedbackPrompt.conversation_id', $lobby->id)
        );

    // Dismiss hides prompt permanently for that lobby
    $this->actingAs($alice)->post(route('feedback.prompts.dismiss', $lobby))->assertRedirect();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $this->travel(3)->hours();
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    $this->travelBack();
});

test('batch feedback supports partial squad ratings, atomic submit-and-leave, and enforces low-trust guards', function () {
    $alice = User::factory()->create(['reputation_score' => 80]); // Trusted: ±3
    $bob = User::factory()->create(['reputation_score' => 50]);
    $charlie = User::factory()->create(['reputation_score' => 50]);
    $lowTrust = User::factory()->create(['reputation_score' => 15]);

    $lobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'CS2',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(10),
    ]);
    $lobby->forceFill(['created_at' => now()->subMinutes(70)])->save();
    $lobby->users()->attach([$alice->id, $bob->id, $charlie->id, $lowTrust->id]);

    // Low Trust user cannot include a negative rating in a batch
    $this->actingAs($lowTrust)->post(route('feedback.batch'), [
        'conversation_id' => $lobby->id,
        'ratings' => [
            ['recipient_id' => $bob->id, 'rating' => -1, 'tags' => ['toxic']],
        ],
    ])->assertSessionHasErrors('ratings.0.rating');
    expect($bob->fresh()->reputation_score)->toBe(50);

    // Alice submits a partial batch rating only Bob (skipping Charlie & lowTrust)
    $this->actingAs($alice)->post(route('feedback.batch'), [
        'conversation_id' => $lobby->id,
        'ratings' => [
            ['recipient_id' => $bob->id, 'rating' => 1, 'tags' => ['good_comms'], 'comment' => 'Great calls'],
        ],
    ])->assertRedirect();

    expect($bob->fresh()->reputation_score)->toBe(53);
    expect($charlie->fresh()->reputation_score)->toBe(50);
    expect($lobby->fresh()->hasParticipant($alice))->toBeTrue();

    // Prompt is marked dismissed after batch submit so it won't nag again
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.pendingFeedbackPrompt', null));

    // Atomic submit-and-leave from a second lobby
    $dave = User::factory()->create(['reputation_score' => 50]);
    $lobby2 = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(11),
    ]);
    $lobby2->forceFill(['created_at' => now()->subMinutes(25)])->save();
    $lobby2->users()->attach([$alice->id, $dave->id]);

    $this->actingAs($alice)->post(route('feedback.batch'), [
        'conversation_id' => $lobby2->id,
        'leave_after' => true,
        'ratings' => [
            ['recipient_id' => $dave->id, 'rating' => 1, 'tags' => ['team_player']],
        ],
    ])->assertRedirect(route('dashboard'));

    expect($dave->fresh()->reputation_score)->toBe(53);
    expect($lobby2->fresh()->hasParticipant($alice))->toBeFalse();
});
