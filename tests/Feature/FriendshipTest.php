<?php

use App\Models\Friendship;
use App\Models\User;

test('user can search players, send friend request, and recipient can accept', function () {
    $alice = User::factory()->create(['name' => 'AliceGamer']);
    $bob = User::factory()->create(['name' => 'BobSniper']);

    $this->actingAs($alice)
        ->getJson(route('friends.search', ['query' => 'Bob']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'BobSniper']);

    $this->actingAs($alice)->post(route('friends.request', $bob))->assertRedirect();

    $friendship = Friendship::firstOrFail();
    expect($friendship->status)->toBe(Friendship::STATUS_PENDING);

    // Bob is already requested, so search excludes him
    $this->actingAs($alice)
        ->getJson(route('friends.search', ['query' => 'Bob']))
        ->assertOk()
        ->assertJsonCount(0);

    // Alice cannot accept her own sent request
    $this->actingAs($alice)->post(route('friends.accept', $friendship))->assertForbidden();

    // Bob accepts
    $this->actingAs($bob)->post(route('friends.accept', $friendship))->assertRedirect();
    expect($friendship->refresh()->status)->toBe(Friendship::STATUS_ACCEPTED);
});

test('user cannot friend themselves and outsiders cannot decline requests', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $outsider = User::factory()->create();

    $this->actingAs($alice)->post(route('friends.request', $alice))->assertUnprocessable();

    $friendship = Friendship::create([
        'user_id' => $alice->id,
        'friend_id' => $bob->id,
        'status' => Friendship::STATUS_PENDING,
    ]);

    $this->actingAs($outsider)->post(route('friends.decline', $friendship))->assertForbidden();
    $this->actingAs($bob)->post(route('friends.decline', $friendship))->assertRedirect();

    $this->assertDatabaseMissing('friendships', ['id' => $friendship->id]);
});
