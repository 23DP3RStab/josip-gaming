<?php

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\Rank;
use App\Models\User;
use App\Models\UserBlock;

test('blocking a user removes existing friendship and prevents search and friend requests in both directions', function () {
    $alice = User::factory()->create(['name' => 'AliceGamer']);
    $bob = User::factory()->create(['name' => 'BobSniper']);

    Friendship::create([
        'user_id' => $alice->id,
        'friend_id' => $bob->id,
        'status' => Friendship::STATUS_ACCEPTED,
    ]);

    $this->actingAs($alice)
        ->post(route('blocks.store', $bob))
        ->assertRedirect();

    $this->assertDatabaseHas('user_blocks', [
        'blocker_id' => $alice->id,
        'blocked_id' => $bob->id,
    ]);
    $this->assertDatabaseCount('friendships', 0);

    // Hidden from player search in both directions
    $this->actingAs($alice)
        ->getJson(route('friends.search', ['query' => 'Bob']))
        ->assertOk()
        ->assertExactJson([]);

    $this->actingAs($bob)
        ->getJson(route('friends.search', ['query' => 'Alice']))
        ->assertOk()
        ->assertExactJson([]);

    // Blocked user cannot send friend request to blocker
    $this->actingAs($bob)
        ->post(route('friends.request', $alice))
        ->assertRedirect()
        ->assertSessionHas('error');
    $this->assertDatabaseCount('friendships', 0);

    // Blocker cannot send friend request while block is active
    $this->actingAs($alice)
        ->post(route('friends.request', $bob))
        ->assertRedirect()
        ->assertSessionHas('error');
    $this->assertDatabaseCount('friendships', 0);

    // Unblocking restores ability to search and add
    $this->actingAs($alice)
        ->delete(route('blocks.destroy', $bob))
        ->assertRedirect();
    $this->assertDatabaseCount('user_blocks', 0);

    $this->actingAs($bob)
        ->post(route('friends.request', $alice))
        ->assertRedirect()
        ->assertSessionHas('success');
    $this->assertDatabaseCount('friendships', 1);
});

test('user cannot block themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('blocks.store', $user))
        ->assertStatus(422);
});

test('blocking prevents starting private chats and sending messages in existing private chats', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    // Create existing private chat before block
    $privateChat = Conversation::create([
        'type' => Conversation::TYPE_PRIVATE,
        'status' => Conversation::STATUS_ACTIVE,
    ]);
    $privateChat->users()->attach([$alice->id, $bob->id]);

    $this->actingAs($alice)->post(route('blocks.store', $bob))->assertRedirect();

    // Cannot start private chat in either direction
    $this->actingAs($bob)
        ->post(route('chat.private', $alice))
        ->assertRedirect()
        ->assertSessionHas('error');

    // Cannot send messages in existing private chat in either direction
    $this->actingAs($bob)
        ->post(route('chat.messages.store', $privateChat), ['message_text' => 'Hey'])
        ->assertForbidden();

    $this->actingAs($alice)
        ->post(route('chat.messages.store', $privateChat), ['message_text' => 'Hey'])
        ->assertForbidden();

    // After unblocking, messaging works again
    $this->actingAs($alice)->delete(route('blocks.destroy', $bob))->assertRedirect();

    $this->actingAs($bob)
        ->post(route('chat.messages.store', $privateChat), ['message_text' => 'All good now'])
        ->assertRedirect();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $privateChat->id,
        'user_id' => $bob->id,
        'message_text' => 'All good now',
    ]);
});

test('matchmaking never places mutually blocked players into the same 2-player lobby', function () {
    $game = Game::factory()->create(['name' => 'CS2', 'max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $charlie = User::factory()->create();

    $accA = GameAccount::factory()->create(['user_id' => $alice->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accB = GameAccount::factory()->create(['user_id' => $bob->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accC = GameAccount::factory()->create(['user_id' => $charlie->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    UserBlock::create(['blocker_id' => $alice->id, 'blocked_id' => $bob->id]);

    $payload = [
        'mood' => 'competitive',
        'mic_required' => false,
        'language' => 'en',
        'lobby_size' => 2,
    ];

    $this->actingAs($alice)->post(route('queue.join'), [...$payload, 'game_account_id' => $accA->id]);
    $this->actingAs($bob)->post(route('queue.join'), [...$payload, 'game_account_id' => $accB->id]);

    // Alice and Bob must NOT match together
    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);
    $this->assertDatabaseCount('match_queues', 2);

    // Charlie joins and matches with Alice (earliest compatible), leaving Bob queued
    $this->actingAs($charlie)->post(route('queue.join'), [...$payload, 'game_account_id' => $accC->id]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$alice->id, $charlie->id])->sort()->values()->all());
    $this->assertDatabaseHas('match_queues', ['user_id' => $bob->id]);
});

test('matchmaking selects a conflict-free 3-player squad when two queued players have blocked each other', function () {
    $game = Game::factory()->create(['name' => 'Apex', 'max_party_size' => 5]);
    $rank = Rank::factory()->create(['game_id' => $game->id]);

    $a = User::factory()->create();
    $b = User::factory()->create();
    $c = User::factory()->create();
    $d = User::factory()->create();

    $accA = GameAccount::factory()->create(['user_id' => $a->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accB = GameAccount::factory()->create(['user_id' => $b->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accC = GameAccount::factory()->create(['user_id' => $c->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);
    $accD = GameAccount::factory()->create(['user_id' => $d->id, 'game_id' => $game->id, 'rank_id' => $rank->id]);

    // A blocked C
    UserBlock::create(['blocker_id' => $a->id, 'blocked_id' => $c->id]);

    $payload = [
        'mood' => 'casual',
        'mic_required' => false,
        'language' => 'en',
        'lobby_size' => 3,
    ];

    $this->actingAs($a)->post(route('queue.join'), [...$payload, 'game_account_id' => $accA->id]);
    $this->actingAs($b)->post(route('queue.join'), [...$payload, 'game_account_id' => $accB->id]);
    $this->actingAs($c)->post(route('queue.join'), [...$payload, 'game_account_id' => $accC->id]);

    // A, B, C cannot form a 3-player lobby because A blocked C
    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);

    // D joins -> matches with A and B, leaving C queued
    $this->actingAs($d)->post(route('queue.join'), [...$payload, 'game_account_id' => $accD->id]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$a->id, $b->id, $d->id])->sort()->values()->all());
    $this->assertDatabaseHas('match_queues', ['user_id' => $c->id]);
});
