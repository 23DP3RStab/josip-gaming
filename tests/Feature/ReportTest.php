<?php

use App\Models\Conversation;
use App\Models\Report;
use App\Models\User;
use App\Models\UserWarning;

test('submitting a report creates a numbered support chat accessible only to reporter and admins', function () {
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $outsider = User::factory()->create();

    $this->actingAs($reporter)
        ->post(route('report.store'), [
            'reported_id' => $target->id,
            'reason' => 'Toxic language',
            'details' => 'Repeated insults in lobby chat.',
        ])
        ->assertRedirect();

    $report = Report::firstOrFail();
    $chat = $report->reportConversation;

    expect($chat)->not->toBeNull();
    expect($chat->type)->toBe(Conversation::TYPE_REPORT);
    expect($chat->game_name)->toBe("Report #{$report->id}");

    // Opening system message exists
    $this->assertDatabaseHas('messages', [
        'conversation_id' => $chat->id,
        'is_system' => true,
    ]);

    // Reporter and admin can view & reply; reported user & outsider are forbidden
    $this->actingAs($reporter)->get(route('chat.show', $chat))->assertOk();
    $this->actingAs($admin)->get(route('chat.show', $chat))->assertOk();
    $this->actingAs($target)->get(route('chat.show', $chat))->assertForbidden();
    $this->actingAs($outsider)->get(route('chat.show', $chat))->assertForbidden();

    // Admin can reply in the report chat
    $this->actingAs($admin)
        ->post(route('chat.messages.store', $chat), ['message_text' => 'Looking into this now.'])
        ->assertRedirect();

    // Cannot rename or leave an open report chat
    $this->actingAs($reporter)->patch(route('chat.update', $chat), ['name' => 'Renamed'])->assertForbidden();
    $this->actingAs($reporter)->post(route('chat.leave', $chat))->assertForbidden();
});

test('user cannot report themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('report.store'), [
            'reported_id' => $user->id,
            'reason' => 'Testing',
        ])
        ->assertSessionHasErrors('reported_id');
});

test('resolving a report posts outcome without leaking internal notes, locks chat, and lets reporter dismiss', function () {
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($reporter)->post(route('report.store'), [
        'reported_id' => $target->id,
        'reason' => 'Griefing',
    ]);

    $report = Report::firstOrFail();
    $chat = $report->reportConversation;

    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $report), [
            'action' => Report::ACTION_DISMISSED,
            'resolution_note' => 'SECRET INTERNAL NOTE',
            'reporter_message' => 'Thank you for letting us know.',
        ])
        ->assertRedirect();

    $report->refresh();
    $chat->refresh();

    expect($report->status)->toBe(Report::STATUS_RESOLVED);
    expect($report->resolved_by)->toBe($admin->id);
    expect($report->resolution_note)->toBe('SECRET INTERNAL NOTE');
    expect($chat->status)->toBe(Conversation::STATUS_CLOSED);

    $resolutionMsg = $chat->messages()->latest('id')->first();
    expect($resolutionMsg->is_system)->toBeTrue();
    expect($resolutionMsg->message_text)->toContain('Dismissed');
    expect($resolutionMsg->message_text)->toContain('Thank you for letting us know.');
    expect($resolutionMsg->message_text)->not->toContain('SECRET INTERNAL NOTE');

    // Closed report chat rejects new messages
    $this->actingAs($reporter)
        ->post(route('chat.messages.store', $chat), ['message_text' => 'One more thing'])
        ->assertForbidden();

    // Reporter can dismiss resolved chat without deleting transcript for admins
    $this->actingAs($reporter)
        ->post(route('chat.leave', $chat))
        ->assertRedirect(route('dashboard'));

    expect($report->refresh()->reporter_dismissed_at)->not->toBeNull();
    $this->assertDatabaseHas('conversations', ['id' => $chat->id]);
    $this->actingAs($admin)->get(route('chat.show', $chat))->assertOk();
});

test('admin can resolve reports with warning, mute, temp ban, and permanent ban', function () {
    $reporter = User::factory()->create();
    $admin = User::factory()->admin()->create();

    // 1. Warning + acknowledgement
    $warnedUser = User::factory()->create();
    $warnReport = Report::factory()->create(['reporter_id' => $reporter->id, 'reported_id' => $warnedUser->id]);

    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $warnReport), [
            'action' => Report::ACTION_WARNING,
            'punishment_reason' => 'Keep chat respectful.',
        ])
        ->assertRedirect();

    $warning = UserWarning::where('user_id', $warnedUser->id)->firstOrFail();
    expect($warning->reason)->toBe('Keep chat respectful.');
    expect($warning->acknowledged_at)->toBeNull();

    $this->actingAs($reporter)->post(route('warnings.acknowledge', $warning))->assertForbidden();
    $this->actingAs($warnedUser)->post(route('warnings.acknowledge', $warning))->assertRedirect();
    expect($warning->refresh()->acknowledged_at)->not->toBeNull();

    // 2. Chat mute + unmute
    $mutedUser = User::factory()->create();
    $muteReport = Report::factory()->create(['reporter_id' => $reporter->id, 'reported_id' => $mutedUser->id]);

    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $muteReport), [
            'action' => Report::ACTION_MUTE,
            'duration_hours' => 12,
            'punishment_reason' => 'Chat spam',
        ])
        ->assertRedirect();

    expect($mutedUser->refresh()->isMuted())->toBeTrue();

    $this->actingAs($admin)->post(route('admin.user.unmute', $mutedUser))->assertRedirect();
    expect($mutedUser->refresh()->isMuted())->toBeFalse();

    // 3. Temporary ban
    $tempBanned = User::factory()->create();
    $tempReport = Report::factory()->create(['reporter_id' => $reporter->id, 'reported_id' => $tempBanned->id]);

    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $tempReport), [
            'action' => Report::ACTION_TEMP_BAN,
            'duration_days' => 5,
            'punishment_reason' => 'Repeated griefing',
        ])
        ->assertRedirect();

    expect($tempBanned->refresh()->isBanned())->toBeTrue();
    expect($tempBanned->is_permanently_banned)->toBeFalse();

    // 4. Permanent ban + unban
    $permBanned = User::factory()->create();
    $permReport = Report::factory()->create(['reporter_id' => $reporter->id, 'reported_id' => $permBanned->id]);

    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $permReport), [
            'action' => Report::ACTION_PERM_BAN,
            'punishment_reason' => 'Severe cheating',
        ])
        ->assertRedirect();

    expect($permBanned->refresh()->isBanned())->toBeTrue();
    expect($permBanned->is_permanently_banned)->toBeTrue();

    auth()->logout();
    $this->post('/login', ['email' => $permBanned->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->actingAs($admin)->post(route('admin.user.unban', $permBanned))->assertRedirect();
    expect($permBanned->refresh()->isBanned())->toBeFalse();
});

test('admin cannot apply punishment actions to another admin account', function () {
    $adminA = User::factory()->admin()->create();
    $adminB = User::factory()->admin()->create();
    $reporter = User::factory()->create();

    $report = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'reported_id' => $adminB->id,
    ]);

    $this->actingAs($adminA)
        ->patch(route('admin.reports.resolve', $report), [
            'action' => Report::ACTION_PERM_BAN,
            'punishment_reason' => 'Abuse',
        ])
        ->assertSessionHasErrors('action');

    expect($adminB->refresh()->isBanned())->toBeFalse();
});

test('report chats appear in reportChats separately from regular conversations and hide from admin sidebar once resolved', function () {
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($reporter)->post(route('report.store'), [
        'reported_id' => $target->id,
        'reason' => 'Harassment',
    ]);

    $report = Report::firstOrFail();

    // Reporter sees it in reportChats, NOT regular conversations
    $this->actingAs($reporter)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 1)
            ->where('auth.reportChats.0.report_id', $report->id)
            ->has('auth.conversations', 0)
        );

    // Admin sees pending report in reportChats
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 1)
            ->where('auth.reportChats.0.report_id', $report->id)
        );

    // Resolve the report
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), [
        'action' => Report::ACTION_DISMISSED,
    ]);

    // Hidden from admin sidebar, still visible to reporter until dismissed
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('auth.reportChats', 0));

    $this->actingAs($reporter)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 1)
            ->where('auth.reportChats.0.report_status', Report::STATUS_RESOLVED)
        );

    // Reporter dismisses -> removed from reporter sidebar too
    $this->actingAs($reporter)->post(route('chat.leave', $report->reportConversation));

    $this->actingAs($reporter)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->has('auth.reportChats', 0));
});

test('admin sidebar caps reportChats at 10 while exposing full reportChatsTotal and keeping active ticket', function () {
    $reporter = User::factory()->create();
    $target = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $reports = [];
    for ($i = 0; $i < 12; $i++) {
        $this->travel($i)->seconds();
        $this->actingAs($reporter)->post(route('report.store'), [
            'reported_id' => $target->id,
            'reason' => "Incident #{$i}",
        ]);
        $reports[] = Report::latest('id')->firstOrFail();
    }
    $this->travelBack();

    // Admin sees 10 capped reportChats in sidebar, with true total = 12
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 10)
            ->where('auth.reportChatsTotal', 12)
        );

    // Viewing the oldest report keeps it present in the 10-item admin sidebar list
    $oldestReport = $reports[0];
    $this->actingAs($admin)
        ->get(route('chat.show', $oldestReport->reportConversation))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 10)
            ->where('auth.reportChatsTotal', 12)
            ->where('auth.reportChats.9.report_id', $oldestReport->id)
        );

    // Reporter sees all 12 of their own undismissed reports
    $this->actingAs($reporter)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('auth.reportChats', 12)
            ->where('auth.reportChatsTotal', 12)
        );
});
