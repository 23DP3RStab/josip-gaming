<?php

use App\Models\Conversation;
use App\Models\User;

test('participants can view, message, rename, mark read, and leave a lobby', function () {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->create(['game_name' => 'CS2']);
    $conversation->users()->attach($user->id);

    $this->actingAs($user)->get(route('chat.show', $conversation))->assertOk();

    $this->actingAs($user)
        ->post(route('chat.messages.store', $conversation), ['message_text' => 'Hello squad!'])
        ->assertRedirect();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'user_id' => $user->id,
        'message_text' => 'Hello squad!',
    ]);

    $this->actingAs($user)
        ->patch(route('chat.update', $conversation), ['name' => 'Dream Team'])
        ->assertRedirect();

    expect($conversation->refresh()->game_name)->toBe('Dream Team');

    $this->actingAs($user)
        ->postJson(route('chat.read', $conversation))
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->actingAs($user)
        ->post(route('chat.leave', $conversation))
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
});

test('non-participants are forbidden from all conversation actions', function () {
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $conversation = Conversation::factory()->create();
    $conversation->users()->attach($member->id);

    $this->actingAs($outsider)->get(route('chat.show', $conversation))->assertForbidden();
    $this->actingAs($outsider)->post(route('chat.messages.store', $conversation), ['message_text' => 'Hi'])->assertForbidden();
    $this->actingAs($outsider)->patch(route('chat.update', $conversation), ['name' => 'Hacked'])->assertForbidden();
    $this->actingAs($outsider)->post(route('chat.vote-stay', $conversation))->assertForbidden();
    $this->actingAs($outsider)->post(route('chat.leave', $conversation))->assertForbidden();
    $this->actingAs($outsider)->postJson(route('chat.read', $conversation))->assertForbidden();
});

test('unanimous vote to stay upgrades lobby to permanent group chat', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $lobby = Conversation::factory()->create();
    $lobby->users()->attach([$userA->id, $userB->id]);

    $this->actingAs($userA)->post(route('chat.vote-stay', $lobby))->assertRedirect();
    expect($lobby->refresh()->type)->toBe(Conversation::TYPE_LOBBY);

    $this->actingAs($userB)->post(route('chat.vote-stay', $lobby))->assertRedirect();
    $lobby->refresh();

    expect($lobby->type)->toBe(Conversation::TYPE_GROUP);
    expect($lobby->expires_at)->toBeNull();
    $this->assertDatabaseCount('votes', 0);
});

test('expired lobbies reject new messages and votes', function () {
    $user = User::factory()->create();
    $expiredLobby = Conversation::factory()->expired()->create();
    $expiredLobby->users()->attach($user->id);

    $this->actingAs($user)
        ->post(route('chat.messages.store', $expiredLobby), ['message_text' => 'Too late'])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('chat.vote-stay', $expiredLobby))
        ->assertForbidden();
});

test('private chat reuses existing conversation, blocks self-chat, and blocks renaming', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)->post(route('chat.private', $userA))->assertUnprocessable();

    $first = $this->actingAs($userA)->post(route('chat.private', $userB));
    $conversation = Conversation::where('type', Conversation::TYPE_PRIVATE)->firstOrFail();
    $first->assertRedirect(route('chat.show', $conversation));

    $second = $this->actingAs($userB)->post(route('chat.private', $userA));
    $second->assertRedirect(route('chat.show', $conversation));
    $this->assertDatabaseCount('conversations', 1);

    $this->actingAs($userA)
        ->patch(route('chat.update', $conversation), ['name' => 'Nope'])
        ->assertForbidden();
});

test('incremental chat poll returns only messages after after_id and enforces access', function () {
    $member = User::factory()->create();
    $outsider = User::factory()->create();
    $conversation = Conversation::factory()->create();
    $conversation->users()->attach($member->id);

    $first = $conversation->messages()->create(['user_id' => $member->id, 'message_text' => 'First']);
    $second = $conversation->messages()->create(['user_id' => $member->id, 'message_text' => 'Second']);

    $this->actingAs($outsider)
        ->getJson(route('chat.poll', $conversation))
        ->assertForbidden();

    $this->actingAs($member)
        ->getJson(route('chat.poll', ['conversation' => $conversation->id, 'after_id' => $first->id]))
        ->assertOk()
        ->assertJsonCount(1, 'messages')
        ->assertJsonPath('messages.0.id', $second->id)
        ->assertJsonPath('messages.0.message_text', 'Second');
});

test('muted users cannot message normal chats but can still message in report chats', function () {
    $mutedUser = User::factory()->create();
    $mutedUser->mute(24, 'Spamming');
    $target = User::factory()->create();

    $lobby = Conversation::factory()->create();
    $lobby->users()->attach($mutedUser->id);

    $this->actingAs($mutedUser)
        ->post(route('chat.messages.store', $lobby), ['message_text' => 'Blocked'])
        ->assertForbidden();

    $this->actingAs($mutedUser)
        ->post(route('report.store'), [
            'reported_id' => $target->id,
            'reason' => 'Appeal / harassment',
        ])
        ->assertRedirect();

    $reportConv = Conversation::where('type', Conversation::TYPE_REPORT)->firstOrFail();

    $this->actingAs($mutedUser)
        ->post(route('chat.messages.store', $reportConv), ['message_text' => 'Hello admins'])
        ->assertRedirect();

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $reportConv->id,
        'user_id' => $mutedUser->id,
        'message_text' => 'Hello admins',
    ]);
});
