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

test('low-trust players are isolated into their own matchmaking pool and never match standard players', function () {
    $game = Game::factory()->create(['name' => 'CS2', 'max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $lowA = User::factory()->create(['reputation_score' => 15]);
    $lowB = User::factory()->create(['reputation_score' => 20]);
    $normal = User::factory()->create(['reputation_score' => 55]);

    $accLowA = GameAccount::factory()->create(['user_id' => $lowA->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accLowB = GameAccount::factory()->create(['user_id' => $lowB->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accNormal = GameAccount::factory()->create(['user_id' => $normal->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    $base = ['mood' => 'casual', 'mic_required' => false, 'language' => 'en', 'lobby_size' => 2];

    // Low-trust user cannot opt into trusted_only
    $this->actingAs($lowA)
        ->post(route('queue.join'), [...$base, 'game_account_id' => $accLowA->id, 'trusted_only' => true])
        ->assertSessionHasErrors('trusted_only');

    // Low-trust + Normal do NOT match
    $this->actingAs($lowA)->post(route('queue.join'), [...$base, 'game_account_id' => $accLowA->id]);
    $this->actingAs($normal)->post(route('queue.join'), [...$base, 'game_account_id' => $accNormal->id]);

    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);
    $this->assertDatabaseHas('match_queues', ['user_id' => $lowA->id, 'reputation_pool' => 'low']);
    $this->assertDatabaseHas('match_queues', ['user_id' => $normal->id, 'reputation_pool' => 'standard']);

    // Second Low-Trust player matches cleanly with lowA, leaving normal queued
    $this->actingAs($lowB)->post(route('queue.join'), [...$base, 'game_account_id' => $accLowB->id]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$lowA->id, $lowB->id])->sort()->values()->all());
    $this->assertDatabaseHas('match_queues', ['user_id' => $normal->id]);
});

test('trusted-only queue requires 75+ reputation and matches with other 75+ players across standard and trusted_only pools', function () {
    $game = Game::factory()->create(['name' => 'Valorant', 'max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $trustedOnly = User::factory()->create(['reputation_score' => 80]);
    $standardMid = User::factory()->create(['reputation_score' => 55]);
    $trustedFlex = User::factory()->create(['reputation_score' => 88]);

    $accTO = GameAccount::factory()->create(['user_id' => $trustedOnly->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accMid = GameAccount::factory()->create(['user_id' => $standardMid->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accFlex = GameAccount::factory()->create(['user_id' => $trustedFlex->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    $base = ['mood' => 'competitive', 'mic_required' => true, 'language' => 'en', 'lobby_size' => 2];

    // Standard player (<75) cannot opt into trusted_only
    $this->actingAs($standardMid)
        ->post(route('queue.join'), [...$base, 'game_account_id' => $accMid->id, 'trusted_only' => true])
        ->assertSessionHasErrors('trusted_only');

    // Trusted-only player + Standard (55) player do NOT match
    $this->actingAs($trustedOnly)->post(route('queue.join'), [...$base, 'game_account_id' => $accTO->id, 'trusted_only' => true]);
    $this->actingAs($standardMid)->post(route('queue.join'), [...$base, 'game_account_id' => $accMid->id, 'trusted_only' => false]);

    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);
    $this->assertDatabaseHas('match_queues', ['user_id' => $trustedOnly->id, 'reputation_pool' => 'trusted_only']);

    // Another Trusted (88) player queuing normally satisfies trustedOnly's >=75 constraint and matches cleanly!
    $this->actingAs($trustedFlex)->post(route('queue.join'), [...$base, 'game_account_id' => $accFlex->id, 'trusted_only' => false]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$trustedOnly->id, $trustedFlex->id])->sort()->values()->all());
    $this->assertDatabaseHas('match_queues', ['user_id' => $standardMid->id]);
});
