<?php

use App\Models\Conversation;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Rank;
use App\Models\User;

test('user can join and leave matchmaking queue and check status', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);
    $account = GameAccount::factory()->create([
        'user_id' => $user->id,
        'game_id' => $game->id,
        'rank_id' => $rank->id,
    ]);

    $this->actingAs($user)
        ->post(route('queue.join'), [
            'game_account_id' => $account->id,
            'mood' => 'competitive',
            'mic_required' => true,
            'language' => 'en',
            'lobby_size' => 2,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('match_queues', ['user_id' => $user->id]);

    $this->actingAs($user)
        ->getJson(route('queue.status'))
        ->assertOk()
        ->assertJson([
            'matched' => false,
            'in_queue' => true,
        ]);

    $this->actingAs($user)->post(route('queue.leave'))->assertRedirect();
    $this->assertDatabaseMissing('match_queues', ['user_id' => $user->id]);
});

test('user cannot join queue using another users game account', function () {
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
        ->post(route('queue.join'), [
            'game_account_id' => $account->id,
            'mood' => 'casual',
            'mic_required' => false,
            'language' => 'en',
            'lobby_size' => 2,
        ])
        ->assertSessionHasErrors('game_account_id');
});

test('two compatible players are matched into an active lobby', function () {
    $game = Game::factory()->create(['name' => 'Valorant', 'max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $accountA = GameAccount::factory()->create(['user_id' => $userA->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accountB = GameAccount::factory()->create(['user_id' => $userB->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    $payload = [
        'mood' => 'casual',
        'mic_required' => true,
        'language' => 'lv',
        'lobby_size' => 2,
    ];

    $this->actingAs($userA)->post(route('queue.join'), [...$payload, 'game_account_id' => $accountA->id]);
    $response = $this->actingAs($userB)->post(route('queue.join'), [...$payload, 'game_account_id' => $accountB->id]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->game_name)->toBe('Valorant');
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())->toBe([$userA->id, $userB->id]);
    $response->assertRedirect(route('chat.show', $lobby));
    $this->assertDatabaseCount('match_queues', 0);
});

test('lobby size cannot exceed game max party size', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['max_party_size' => 2]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);
    $account = GameAccount::factory()->create(['user_id' => $user->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    $this->actingAs($user)
        ->post(route('queue.join'), [
            'game_account_id' => $account->id,
            'mood' => 'casual',
            'mic_required' => false,
            'language' => 'en',
            'lobby_size' => 5,
        ])
        ->assertSessionHasErrors('lobby_size');
});
