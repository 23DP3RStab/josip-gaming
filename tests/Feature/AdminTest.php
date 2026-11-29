<?php

use App\Models\Game;
use App\Models\Rank;
use App\Models\Report;
use App\Models\User;

test('non-admin users are forbidden from admin routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.export'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.games.store'), ['name' => 'Test', 'max_party_size' => 5])->assertForbidden();
});

test('admin dashboard handles invalid sort columns safely without SQL injection', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard', [
            'tab' => 'users',
            'sort_by' => 'id; DROP TABLE users;--',
            'sort_dir' => 'INVALID',
        ]))
        ->assertOk();
});

test('admin can toggle roles, ban, and unban other users but not themselves', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    // Cannot demote or ban self
    $this->actingAs($admin)->patch(route('admin.user.role', $admin))->assertSessionHas('error');
    expect($admin->refresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.user.ban', $admin), ['days' => 5, 'reason' => 'Self'])
        ->assertSessionHas('error');
    expect($admin->refresh()->isBanned())->toBeFalse();

    // Toggle role on target
    $this->actingAs($admin)->patch(route('admin.user.role', $target))->assertRedirect();
    expect($target->refresh()->isAdmin())->toBeTrue();

    // Ban requires valid days and reason
    $this->actingAs($admin)
        ->post(route('admin.user.ban', $target), ['days' => 0, 'reason' => ''])
        ->assertSessionHasErrors(['days', 'reason']);

    // Valid ban persists and sets isBanned
    $this->actingAs($admin)
        ->post(route('admin.user.ban', $target), ['days' => 10, 'reason' => 'Cheating'])
        ->assertRedirect();

    $target->refresh();
    expect($target->isBanned())->toBeTrue();
    expect($target->ban_reason)->toBe('Cheating');

    // Unban clears ban
    $this->actingAs($admin)->post(route('admin.user.unban', $target))->assertRedirect();
    expect($target->refresh()->isBanned())->toBeFalse();
});

test('admin can manage games, ranks, reports, and export sanitized CSV', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => '=CMD()']);

    // Store game
    $this->actingAs($admin)
        ->post(route('admin.games.store'), ['name' => 'Apex Legends', 'max_party_size' => 3])
        ->assertRedirect();

    $game = Game::where('name', 'Apex Legends')->firstOrFail();

    // Store rank
    $this->actingAs($admin)
        ->post(route('admin.ranks.store', $game), ['name' => 'Predator'])
        ->assertRedirect();

    $rank = Rank::where('game_id', $game->id)->where('name', 'Predator')->firstOrFail();
    expect($rank->weight)->toBe(1);

    // Delete rank & game
    $this->actingAs($admin)->delete(route('admin.ranks.destroy', $rank))->assertRedirect();
    $this->assertDatabaseMissing('ranks', ['id' => $rank->id]);

    $this->actingAs($admin)->delete(route('admin.games.destroy', $game))->assertRedirect();
    $this->assertDatabaseMissing('games', ['id' => $game->id]);

    // Resolve report
    $report = Report::factory()->create();
    $this->actingAs($admin)
        ->patch(route('admin.reports.resolve', $report), ['action' => Report::ACTION_DISMISSED])
        ->assertRedirect();
    expect($report->refresh()->status)->toBe(Report::STATUS_RESOLVED);
    expect($report->resolution_action)->toBe(Report::ACTION_DISMISSED);

    // CSV export sanitizes formula injection
    $csvResponse = $this->actingAs($admin)->get(route('admin.export'));
    $csvResponse->assertOk();
    $content = $csvResponse->streamedContent();
    expect($content)->toContain("'=CMD()");
});
