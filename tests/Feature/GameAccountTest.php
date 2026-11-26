<?php

use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Rank;
use App\Models\User;

test('user can create a game account with a matching rank', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create();
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $response = $this->actingAs($user)->post(route('game-accounts.store'), [
        'game_id' => $game->id,
        'rank_id' => $rank->id,
        'in_game_name' => 'JosipPro',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('game_accounts', [
        'user_id' => $user->id,
        'game_id' => $game->id,
        'rank_id' => $rank->id,
        'in_game_name' => 'JosipPro',
    ]);
});

test('user cannot create a game account with a rank from another game', function () {
    $user = User::factory()->create();
    $gameA = Game::factory()->create();
    $gameB = Game::factory()->create();
    $rankB = Rank::factory()->create(['game_id' => $gameB->id]);

    $response = $this->actingAs($user)->post(route('game-accounts.store'), [
        'game_id' => $gameA->id,
        'rank_id' => $rankB->id,
        'in_game_name' => 'Mismatch',
    ]);

    $response->assertSessionHasErrors('rank_id');
    $this->assertDatabaseCount('game_accounts', 0);
});

test('user can update and delete their own game account', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create();
    $rank1 = Rank::factory()->create(['game_id' => $game->id]);
    $rank2 = Rank::factory()->create(['game_id' => $game->id]);
    $account = GameAccount::factory()->create([
        'user_id' => $user->id,
        'game_id' => $game->id,
        'rank_id' => $rank1->id,
    ]);

    $this->actingAs($user)
        ->patch(route('game-accounts.update', $account), [
            'rank_id' => $rank2->id,
            'in_game_name' => 'UpdatedIGN',
        ])
        ->assertRedirect();

    expect($account->refresh()->rank_id)->toBe($rank2->id);
    expect($account->in_game_name)->toBe('UpdatedIGN');

    $this->actingAs($user)
        ->delete(route('game-accounts.destroy', $account))
        ->assertRedirect();

    $this->assertDatabaseMissing('game_accounts', ['id' => $account->id]);
});

test('user cannot update or delete another users game account', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $game = Game::factory()->create();
    $rank = Rank::factory()->create(['game_id' => $game->id]);
    $account = GameAccount::factory()->create([
        'user_id' => $owner->id,
        'game_id' => $game->id,
        'rank_id' => $rank->id,
    ]);

    $this->actingAs($intruder)
        ->patch(route('game-accounts.update', $account), [
            'rank_id' => $rank->id,
            'in_game_name' => 'Hacked',
        ])
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('game-accounts.destroy', $account))
        ->assertForbidden();
});
