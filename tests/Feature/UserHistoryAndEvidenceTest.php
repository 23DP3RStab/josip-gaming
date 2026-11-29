<?php

use App\Models\Conversation;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;

test('reporting a message captures surrounding context snapshot that survives lobby deletion', function () {
    $reporter = User::factory()->create();
    $offender = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $lobby = Conversation::factory()->create(['game_name' => 'CS2']);
    $lobby->users()->attach([$reporter->id, $offender->id]);

    $m1 = $lobby->messages()->create(['user_id' => $reporter->id, 'message_text' => 'Good luck everyone']);
    $badMsg = $lobby->messages()->create(['user_id' => $offender->id, 'message_text' => 'Very toxic insult']);
    $m3 = $lobby->messages()->create(['user_id' => $reporter->id, 'message_text' => 'Please stop']);

    $this->actingAs($reporter)
        ->post(route('report.store'), [
            'reported_id' => $offender->id,
            'conversation_id' => $lobby->id,
            'reported_message_id' => $badMsg->id,
            'reason' => 'Harassment',
        ])
        ->assertRedirect();

    $report = Report::firstOrFail();

    expect($report->reported_message_id)->toBe($badMsg->id);
    expect($report->evidence_snapshot)->not->toBeNull();
    expect($report->evidence_snapshot['messages'])->toHaveCount(3);
    expect($report->evidence_snapshot['messages'][0]['id'])->toBe($m1->id);
    expect($report->evidence_snapshot['messages'][1]['id'])->toBe($badMsg->id);
    expect($report->evidence_snapshot['messages'][1]['is_reported'])->toBeTrue();
    expect($report->evidence_snapshot['messages'][2]['id'])->toBe($m3->id);

    // Admin can view full live transcript read-only without joining the lobby
    $this->actingAs($reporter)->getJson(route('admin.reports.transcript', $report))->assertForbidden();

    $this->actingAs($admin)
        ->getJson(route('admin.reports.transcript', $report))
        ->assertOk()
        ->assertJsonPath('available', true)
        ->assertJsonCount(3, 'messages')
        ->assertJsonPath('messages.1.is_reported', true);

    expect($lobby->users()->where('users.id', $admin->id)->exists())->toBeFalse();

    // Both players leave -> lobby is deleted, but immutable evidence snapshot persists!
    $this->actingAs($reporter)->post(route('chat.leave', $lobby));
    $this->actingAs($offender)->post(route('chat.leave', $lobby));

    $this->assertDatabaseMissing('conversations', ['id' => $lobby->id]);

    $report->refresh();
    expect($report->evidence_snapshot['messages'])->toHaveCount(3);
    expect($report->evidence_snapshot['messages'][1]['message_text'])->toBe('Very toxic insult');

    $this->actingAs($admin)
        ->getJson(route('admin.reports.transcript', $report))
        ->assertOk()
        ->assertJsonPath('available', false);
});

test('user cannot forge a report referencing another conversations private message', function () {
    $victim = User::factory()->create();
    $other = User::factory()->create();
    $attacker = User::factory()->create();

    $privateChat = Conversation::factory()->privateChat()->create();
    $privateChat->users()->attach([$victim->id, $other->id]);
    $secretMsg = $privateChat->messages()->create([
        'user_id' => $victim->id,
        'message_text' => 'Private secret',
    ]);

    // Attacker tries to attach a conversation they are not in
    $this->actingAs($attacker)
        ->post(route('report.store'), [
            'reported_id' => $victim->id,
            'conversation_id' => $privateChat->id,
            'reason' => 'Trying to leak chat',
        ])
        ->assertSessionHasErrors('conversation_id');

    // Attacker tries to attach a message they don't have access to
    $this->actingAs($attacker)
        ->post(route('report.store'), [
            'reported_id' => $victim->id,
            'reported_message_id' => $secretMsg->id,
            'reason' => 'Trying to leak message',
        ])
        ->assertSessionHasErrors('reported_message_id');
});

test('admin user history aggregates report accuracy, fake reports, penalties, and direct actions into timeline', function () {
    $admin = User::factory()->admin()->create();
    $spamReporter = User::factory()->create(['name' => 'SpamReporter']);
    $offender = User::factory()->create(['name' => 'RepeatOffender']);

    // Non-admin is forbidden
    $this->actingAs($spamReporter)
        ->get(route('admin.users.show', $offender))
        ->assertForbidden();

    // 1. Valid report -> Warning
    $r1 = Report::factory()->create(['reporter_id' => $spamReporter->id, 'reported_id' => $offender->id, 'reason' => 'R1']);
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r1), [
        'action' => Report::ACTION_WARNING,
        'punishment_reason' => 'Be nice',
    ]);

    // 2. Dismissed report
    $r2 = Report::factory()->create(['reporter_id' => $spamReporter->id, 'reported_id' => $offender->id, 'reason' => 'R2']);
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r2), [
        'action' => Report::ACTION_DISMISSED,
    ]);

    // 3. Fake report
    $r3 = Report::factory()->create(['reporter_id' => $spamReporter->id, 'reported_id' => $offender->id, 'reason' => 'R3']);
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r3), [
        'action' => Report::ACTION_FAKE_REPORT,
    ]);

    // 4. Pending report
    Report::factory()->create(['reporter_id' => $spamReporter->id, 'reported_id' => $offender->id, 'reason' => 'R4']);

    // Direct admin temp ban + unban on offender (logged in moderation_actions)
    $this->actingAs($admin)->post(route('admin.user.ban', $offender), ['days' => 3, 'reason' => 'Direct ban']);
    $this->actingAs($admin)->post(route('admin.user.unban', $offender));

    // Report-based mute on offender
    $r5 = Report::factory()->create(['reporter_id' => User::factory()->create()->id, 'reported_id' => $offender->id]);
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r5), [
        'action' => Report::ACTION_MUTE,
        'duration_hours' => 6,
        'punishment_reason' => 'Spamming',
    ]);

    // Check SpamReporter history: 4 issued -> 1 valid, 1 dismissed, 1 fake, 1 pending => 33.3% accuracy
    $this->actingAs($admin)
        ->get(route('admin.users.show', $spamReporter))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/UserHistory')
            ->where('summary.reports_issued.total', 4)
            ->where('summary.reports_issued.valid', 1)
            ->where('summary.reports_issued.dismissed', 1)
            ->where('summary.reports_issued.fake', 1)
            ->where('summary.reports_issued.pending', 1)
            ->where('summary.reports_issued.accuracy_rate', 33.3)
            ->has('timeline', 4)
        );

    // Check RepeatOffender history: 5 reports received (2 upheld), 3 penalties (1 warning, 1 mute, 1 temp ban) + 1 unban = 9 timeline entries
    $this->actingAs($admin)
        ->get(route('admin.users.show', $offender))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/UserHistory')
            ->where('summary.reports_received.total', 5)
            ->where('summary.reports_received.upheld', 2)
            ->where('summary.reports_received.dismissed', 1)
            ->where('summary.reports_received.fake', 1)
            ->where('summary.reports_received.pending', 1)
            ->where('summary.penalties.total', 3)
            ->where('summary.penalties.warnings', 1)
            ->where('summary.penalties.mutes', 1)
            ->where('summary.penalties.temp_bans', 1)
            ->where('summary.penalties.perm_bans', 0)
            ->has('timeline', 9)
        );

    expect(ModerationAction::where('user_id', $offender->id)->count())->toBe(4);
});
