<?php

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Services\ReputationService;
use Inertia\Testing\AssertableInertia as Assert;

test('users default to 50 reputation and resolve tiers and clamping accurately', function () {
    $user = User::factory()->create();
    $service = app(ReputationService::class);

    expect($user->fresh()->reputation_score)->toBe(50);
    expect($user->fresh()->reputationTier())->toBe(User::TIER_GOOD);

    $service->adjust($user, 30, ReputationEvent::TYPE_ADMIN_ADJUSTMENT);
    expect($user->fresh()->reputation_score)->toBe(80);
    expect($user->fresh()->reputationTier())->toBe(User::TIER_TRUSTED);
    expect($user->fresh()->isTrusted())->toBeTrue();

    // Clamps cleanly at 100
    $evMax = $service->adjust($user, 50, ReputationEvent::TYPE_ADMIN_ADJUSTMENT);
    expect($user->fresh()->reputation_score)->toBe(100);
    expect($evMax->delta)->toBe(20);
    expect($evMax->score_after)->toBe(100);

    // Drops into cautious and low trust, clamping at 0
    $service->adjust($user, -60, ReputationEvent::TYPE_ADMIN_ADJUSTMENT);
    expect($user->fresh()->reputation_score)->toBe(40);
    expect($user->fresh()->reputationTier())->toBe(User::TIER_CAUTIOUS);

    $evMin = $service->adjust($user, -60, ReputationEvent::TYPE_ADMIN_ADJUSTMENT);
    expect($user->fresh()->reputation_score)->toBe(0);
    expect($evMin->delta)->toBe(-40);
    expect($user->fresh()->reputationTier())->toBe(User::TIER_LOW_TRUST);
    expect($user->fresh()->isLowTrust())->toBeTrue();
});

test('report resolutions apply reputation deltas to both reported user and reporter', function () {
    $admin = User::factory()->admin()->create();
    $reporter = User::factory()->create();
    $targetA = User::factory()->create();
    $targetB = User::factory()->create();
    $targetC = User::factory()->create();
    $targetD = User::factory()->create();

    // Dismissed -> 0 change
    $this->actingAs($reporter)->post(route('report.store'), ['reported_id' => $targetA->id, 'reason' => 'Unclear']);
    $dismissedReport = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $dismissedReport), ['action' => Report::ACTION_DISMISSED]);
    expect($reporter->fresh()->reputation_score)->toBe(50);
    expect($targetA->fresh()->reputation_score)->toBe(50);

    // Warning -> -8 target, +3 reporter
    $this->actingAs($reporter)->post(route('report.store'), ['reported_id' => $targetA->id, 'reason' => 'Rude']);
    $warnReport = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $warnReport), [
        'action' => Report::ACTION_WARNING,
        'punishment_reason' => 'Be respectful',
    ]);
    expect($targetA->fresh()->reputation_score)->toBe(42);
    expect($reporter->fresh()->reputation_score)->toBe(53);

    // Mute -> -15 target, +3 reporter
    $this->actingAs($reporter)->post(route('report.store'), ['reported_id' => $targetB->id, 'reason' => 'Spam']);
    $muteReport = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $muteReport), [
        'action' => Report::ACTION_MUTE,
        'duration_hours' => 12,
        'punishment_reason' => 'Chat spam',
    ]);
    expect($targetB->fresh()->reputation_score)->toBe(35);
    expect($reporter->fresh()->reputation_score)->toBe(56);

    // Temp ban -> -25 target, +3 reporter
    $this->actingAs($reporter)->post(route('report.store'), ['reported_id' => $targetC->id, 'reason' => 'Griefing']);
    $tempBanReport = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $tempBanReport), [
        'action' => Report::ACTION_TEMP_BAN,
        'duration_days' => 7,
        'punishment_reason' => 'Griefing',
    ]);
    expect($targetC->fresh()->reputation_score)->toBe(25);
    expect($reporter->fresh()->reputation_score)->toBe(59);

    // Perm ban -> target drops to 0, +3 reporter
    $this->actingAs($reporter)->post(route('report.store'), ['reported_id' => $targetD->id, 'reason' => 'Cheating']);
    $permBanReport = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $permBanReport), [
        'action' => Report::ACTION_PERM_BAN,
        'punishment_reason' => 'Cheating',
    ]);
    expect($targetD->fresh()->reputation_score)->toBe(0);
    expect($reporter->fresh()->reputation_score)->toBe(62);
});

test('repeat fake reports reduce reputation and automatically impose escalating report bans', function () {
    $admin = User::factory()->admin()->create();
    $spammer = User::factory()->create();
    $target = User::factory()->create();

    // 1st fake report: -8 rep, no report ban yet
    $this->actingAs($spammer)->post(route('report.store'), ['reported_id' => $target->id, 'reason' => 'Fake 1']);
    $r1 = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r1), ['action' => Report::ACTION_FAKE_REPORT]);

    expect($spammer->fresh()->reputation_score)->toBe(42);
    expect($spammer->fresh()->isReportBanned())->toBeFalse();

    // 2nd fake report within 30d: -8 rep + automatic 7-day report ban
    $this->actingAs($spammer)->post(route('report.store'), ['reported_id' => $target->id, 'reason' => 'Fake 2']);
    $r2 = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r2), ['action' => Report::ACTION_FAKE_REPORT]);

    expect($spammer->fresh()->reputation_score)->toBe(34);
    expect($spammer->fresh()->isReportBanned())->toBeTrue();
    expect((int) round(now()->diffInDays($spammer->fresh()->report_banned_until)))->toBe(7);

    // Report-banned user cannot submit new reports
    $this->actingAs($spammer->fresh())
        ->post(route('report.store'), ['reported_id' => $target->id, 'reason' => 'Blocked attempt'])
        ->assertSessionHasErrors('reason');
    expect(Report::count())->toBe(2);

    // Admin lifts report ban -> user can report again, and 3rd fake report escalates to 30 days
    $this->actingAs($admin)->post(route('admin.user.report-unban', $spammer))->assertRedirect();
    expect($spammer->fresh()->isReportBanned())->toBeFalse();

    $this->actingAs($spammer->fresh())->post(route('report.store'), ['reported_id' => $target->id, 'reason' => 'Fake 3']);
    $r3 = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $r3), ['action' => Report::ACTION_FAKE_REPORT]);

    expect($spammer->fresh()->reputation_score)->toBe(26);
    expect($spammer->fresh()->isReportBanned())->toBeTrue();
    expect((int) round(now()->diffInDays($spammer->fresh()->report_banned_until)))->toBe(30);
    $this->assertDatabaseHas('moderation_actions', [
        'user_id' => $spammer->id,
        'action' => ModerationAction::ACTION_REPORT_BAN,
        'duration_days' => 30,
    ]);
});

test('admin can manually report-ban during fake report resolution, adjust reputation, and view ledger', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $player = User::factory()->create();
    $target = User::factory()->create();

    // Manual report-ban duration on 1st fake report
    $this->actingAs($player)->post(route('report.store'), ['reported_id' => $target->id, 'reason' => 'Trolling']);
    $report = Report::latest('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), [
        'action' => Report::ACTION_FAKE_REPORT,
        'report_ban_days' => 14,
        'reporter_message' => 'Abuse of reporting system',
    ]);

    expect($player->fresh()->isReportBanned())->toBeTrue();
    expect((int) round(now()->diffInDays($player->fresh()->report_banned_until)))->toBe(14);

    // Manual admin reputation adjustment
    $this->actingAs($admin)
        ->post(route('admin.user.reputation', $player), [
            'delta' => 18,
            'reason' => 'Positive community contribution',
        ])
        ->assertRedirect();
    expect($player->fresh()->reputation_score)->toBe(60);

    // Admin cannot adjust own reputation or report-ban another admin
    $this->actingAs($admin)
        ->post(route('admin.user.reputation', $admin), ['delta' => 10, 'reason' => 'Self boost'])
        ->assertSessionHas('error');
    expect($admin->fresh()->reputation_score)->toBe(50);

    $this->actingAs($admin)
        ->post(route('admin.user.report-ban', $otherAdmin), ['days' => 7, 'reason' => 'Test'])
        ->assertSessionHas('error');
    expect($otherAdmin->fresh()->isReportBanned())->toBeFalse();

    // Admin user history exposes reputationEvents and score
    $this->actingAs($admin)
        ->get(route('admin.users.show', $player))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/UserHistory')
            ->where('targetUser.reputation_score', 60)
            ->where('targetUser.is_report_banned', true)
            ->has('reputationEvents', 2)
        );

    // Admin dashboard supports sorting users by reputation_score
    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['tab' => 'users', 'sort_by' => 'reputation_score', 'sort_dir' => 'desc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort_by', 'reputation_score')
            ->where('users.data.0.id', $player->id)
        );
});

test('low-trust accounts cannot rename group chats and are capped at 3 friend requests per 24 hours', function () {
    $lowTrust = User::factory()->create(['reputation_score' => 20]);
    $normal = User::factory()->create(['reputation_score' => 50]);
    $targets = User::factory()->count(4)->create();

    $group = Conversation::create([
        'type' => Conversation::TYPE_GROUP,
        'game_name' => 'Original Squad',
        'status' => Conversation::STATUS_ACTIVE,
    ]);
    $group->users()->attach([$lowTrust->id, $normal->id]);

    // Low-trust cannot rename
    $this->actingAs($lowTrust)
        ->patch(route('chat.update', $group), ['name' => 'Hacked Name'])
        ->assertForbidden();
    expect($group->fresh()->game_name)->toBe('Original Squad');

    // Normal user can rename
    $this->actingAs($normal)
        ->patch(route('chat.update', $group), ['name' => 'Renamed Squad'])
        ->assertRedirect();
    expect($group->fresh()->game_name)->toBe('Renamed Squad');

    // Low-trust can send 3 friend requests within 24h, 4th is blocked
    for ($i = 0; $i < 3; $i++) {
        $this->actingAs($lowTrust)
            ->post(route('friends.request', $targets[$i]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }
    expect(Friendship::where('user_id', $lowTrust->id)->count())->toBe(3);

    $this->actingAs($lowTrust)
        ->post(route('friends.request', $targets[3]))
        ->assertRedirect()
        ->assertSessionHas('error');
    expect(Friendship::where('user_id', $lowTrust->id)->count())->toBe(3);
});
