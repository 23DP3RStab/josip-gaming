<?php

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Game;
use App\Models\GameAccount;
use App\Models\MatchParty;
use App\Models\MatchPartyMember;
use App\Models\MatchQueue;
use App\Models\Rank;
use App\Models\User;
use App\Models\UserBlock;
use Inertia\Testing\AssertableInertia as Assert;

function makeFriends(User $a, User $b): void
{
    Friendship::create([
        'user_id' => $a->id,
        'friend_id' => $b->id,
        'status' => Friendship::STATUS_ACCEPTED,
    ]);
}

function makeAccount(User $user, Game $game, Rank $rank, string $ign = 'Player'): GameAccount
{
    return GameAccount::create([
        'user_id' => $user->id,
        'game_id' => $game->id,
        'rank_id' => $rank->id,
        'in_game_name' => $ign,
    ]);
}

test('friends can form a party, accept invites, ready up, reset ready on filter change, and transfer leadership on leave', function () {
    $game = Game::create(['name' => 'Valorant', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);

    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $charlie = User::factory()->create();

    makeFriends($alice, $bob);
    makeFriends($alice, $charlie);

    $aliceAcc = makeAccount($alice, $game, $gold, 'Alice#1');
    makeAccount($bob, $game, $gold, 'Bob#1');
    makeAccount($charlie, $game, $gold, 'Charlie#1');

    // Alice invites Bob -> creates party automatically
    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $bob->id,
        'game_account_id' => $aliceAcc->id,
        'mood' => 'competitive',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => true,
    ])->assertRedirect();

    $party = MatchParty::firstOrFail();
    expect($party->leader_id)->toBe($alice->id);
    expect($party->lobby_size)->toBe(5);

    // Pending invite shows in Bob's shared Inertia props and blocks Alice from starting
    $this->actingAs($bob)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.partyInvites', 1)
            ->where('auth.partyInvites.0.party_id', $party->id)
        );

    $this->actingAs($alice)->post(route('party.start'))
        ->assertSessionHasErrors('party');

    // Bob accepts invite -> auto-picks his Valorant account, starts unready
    $this->actingAs($bob)->post(route('party.accept', $party))->assertRedirect();
    expect(
        MatchPartyMember::where('party_id', $party->id)->where('user_id', $bob->id)->first()->is_ready
    )->toBeFalse();

    // Alice cannot start until Bob is ready
    $this->actingAs($alice)->post(route('party.start'))
        ->assertSessionHasErrors('party');

    // Bob readies up
    $this->actingAs($bob)->post(route('party.ready'))->assertRedirect();
    expect(
        MatchPartyMember::where('party_id', $party->id)->where('user_id', $bob->id)->first()->is_ready
    )->toBeTrue();

    // Leader changing filters resets Bob's ready state
    $this->actingAs($alice)->patch(route('party.filters'), [
        'game_account_id' => $aliceAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => false,
    ])->assertRedirect();

    expect(
        MatchPartyMember::where('party_id', $party->id)->where('user_id', $bob->id)->first()->is_ready
    )->toBeFalse();

    // Leader invites Charlie then cancels the pending invite
    $this->actingAs($alice)->post(route('party.invite'), ['user_id' => $charlie->id])->assertRedirect();
    expect($party->pendingInvites()->count())->toBe(1);
    $this->actingAs($alice)->delete(route('party.kick', $charlie))->assertRedirect();
    expect($party->pendingInvites()->count())->toBe(0);

    // Leader leaves -> Bob is promoted to leader
    $this->actingAs($alice)->post(route('party.leave'))->assertRedirect();
    expect($party->fresh()->leader_id)->toBe($bob->id);

    // Last member leaves -> party is dissolved
    $this->actingAs($bob)->post(route('party.leave'))->assertRedirect();
    expect(MatchParty::count())->toBe(0);
});

test('pre-made parties match with solos and other parties into exact lobby_size and auto-dissolve', function () {
    $game = Game::create(['name' => 'CS2', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);

    // Party 1 (Duo: Alice + Bob)
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    makeFriends($alice, $bob);
    $aliceAcc = makeAccount($alice, $game, $gold, 'Alice');
    makeAccount($bob, $game, $gold, 'Bob');

    // Party 2 (Trio: Charlie + Dave + Eve)
    $charlie = User::factory()->create();
    $dave = User::factory()->create();
    $eve = User::factory()->create();
    makeFriends($charlie, $dave);
    makeFriends($charlie, $eve);
    $charlieAcc = makeAccount($charlie, $game, $gold, 'Charlie');
    makeAccount($dave, $game, $gold, 'Dave');
    makeAccount($eve, $game, $gold, 'Eve');

    // Build Duo and start searching (5-player lobby)
    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $bob->id,
        'game_account_id' => $aliceAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => false,
    ]);
    $duo = MatchParty::firstOrFail();
    $this->actingAs($bob)->post(route('party.accept', $duo));
    $this->actingAs($bob)->post(route('party.ready'));

    $this->actingAs($alice)->post(route('party.start'))->assertRedirect();
    expect($duo->fresh()->status)->toBe(MatchParty::STATUS_SEARCHING);
    expect(MatchQueue::where('party_id', $duo->id)->count())->toBe(2);

    // Any member (Bob, non-leader) can cancel the whole party's search
    $this->actingAs($bob)->post(route('queue.leave'))->assertRedirect();
    expect($duo->fresh()->status)->toBe(MatchParty::STATUS_FORMING);
    expect(MatchQueue::where('party_id', $duo->id)->count())->toBe(0);

    // Restart Duo search
    $this->actingAs($alice)->post(route('party.start'))->assertRedirect();
    expect(MatchQueue::where('party_id', $duo->id)->count())->toBe(2);

    // Build Trio and start searching -> matches 2 + 3 = 5 immediately!
    $this->actingAs($charlie)->post(route('party.invite'), [
        'user_id' => $dave->id,
        'game_account_id' => $charlieAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => false,
    ]);
    $trio = MatchParty::where('leader_id', $charlie->id)->firstOrFail();
    $this->actingAs($charlie)->post(route('party.invite'), ['user_id' => $eve->id]);
    $this->actingAs($dave)->post(route('party.accept', $trio));
    $this->actingAs($eve)->post(route('party.accept', $trio));
    $this->actingAs($dave)->post(route('party.ready'));
    $this->actingAs($eve)->post(route('party.ready'));

    $response = $this->actingAs($charlie)->post(route('party.start'));

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    $response->assertRedirect(route('chat.show', $lobby));

    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$alice->id, $bob->id, $charlie->id, $dave->id, $eve->id])->sort()->values()->all());

    // Both parties dissolved and all queue rows cleared
    expect(MatchQueue::count())->toBe(0);
    expect(MatchParty::count())->toBe(0);
});

test('mixed-rank parties match at average rank and strict_rank toggle excludes mixed-rank parties while allowing same-rank parties', function () {
    $game = Game::create(['name' => 'Valorant', 'max_party_size' => 5]);
    $bronze = Rank::create(['game_id' => $game->id, 'name' => 'Bronze', 'weight' => 1]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);
    $platinum = Rank::create(['game_id' => $game->id, 'name' => 'Platinum', 'weight' => 5]);

    // Mixed-rank Duo: Bronze (1) + Platinum (5) -> average weight 3 = Gold!
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    makeFriends($alice, $bob);
    $aliceAcc = makeAccount($alice, $game, $bronze, 'BronzeAlice');
    makeAccount($bob, $game, $platinum, 'PlatBob');

    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $bob->id,
        'game_account_id' => $aliceAcc->id,
        'mood' => 'competitive',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
    ]);
    $mixedParty = MatchParty::firstOrFail();
    $this->actingAs($bob)->post(route('party.accept', $mixedParty));
    $this->actingAs($bob)->post(route('party.ready'));

    // Verify Inertia exposes Gold as effective average rank and marks party as mixed-rank
    $this->actingAs($alice)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.activeParty.effective_rank_name', 'Gold')
            ->where('auth.activeParty.is_mixed_rank', true)
            ->where('auth.activeParty.can_use_strict_rank', false)
        );

    // Queue the mixed-rank Duo into 3-player Gold bucket
    $this->actingAs($alice)->post(route('party.start'))->assertRedirect();
    expect(MatchQueue::where('party_id', $mixedParty->id)->first()->rank_id)->toBe($gold->id);

    // Strict-rank Solo Gold joins -> must NOT match the mixed-rank Duo
    $strictSolo = User::factory()->create();
    $strictAcc = makeAccount($strictSolo, $game, $gold, 'StrictGold');
    $this->actingAs($strictSolo)->post(route('queue.join'), [
        'game_account_id' => $strictAcc->id,
        'mood' => 'competitive',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
        'strict_rank' => true,
    ])->assertRedirect();

    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);

    // Flexible Solo Gold (strict_rank = false) joins -> DOES match the mixed-rank Duo!
    $flexSolo = User::factory()->create();
    $flexAcc = makeAccount($flexSolo, $game, $gold, 'FlexGold');
    $this->actingAs($flexSolo)->post(route('queue.join'), [
        'game_account_id' => $flexAcc->id,
        'mood' => 'competitive',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
        'strict_rank' => false,
    ])->assertRedirect();

    $mixedLobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($mixedLobby)->not->toBeNull();
    expect($mixedLobby->users()->pluck('users.id')->all())->toContain($alice->id, $bob->id, $flexSolo->id);
    expect($mixedLobby->users()->pluck('users.id')->all())->not->toContain($strictSolo->id);

    // Now a SAME-RANK Gold+Gold Duo joins -> DOES match the waiting strict-rank Solo Gold!
    $g1 = User::factory()->create();
    $g2 = User::factory()->create();
    makeFriends($g1, $g2);
    $g1Acc = makeAccount($g1, $game, $gold, 'Gold1');
    makeAccount($g2, $game, $gold, 'Gold2');

    $this->actingAs($g1)->post(route('party.invite'), [
        'user_id' => $g2->id,
        'game_account_id' => $g1Acc->id,
        'mood' => 'competitive',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
        'strict_rank' => true,
    ]);
    $sameRankParty = MatchParty::where('leader_id', $g1->id)->firstOrFail();
    $this->actingAs($g2)->post(route('party.accept', $sameRankParty));
    $this->actingAs($g2)->post(route('party.ready'));

    $this->actingAs($g1)->post(route('party.start'))->assertRedirect();

    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(2);
    $strictLobby = Conversation::where('type', Conversation::TYPE_LOBBY)
        ->where('id', '!=', $mixedLobby->id)
        ->first();
    expect($strictLobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$strictSolo->id, $g1->id, $g2->id])->sort()->values()->all());
});

test('parties enforce strictest-tier reputation pools and cross-unit user blocks', function () {
    $game = Game::create(['name' => 'Dota 2', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Archon', 'weight' => 3]);

    // Trusted (85) + Low-Trust (15) party -> forced into Low-Trust pool
    $trusted = User::factory()->create(['reputation_score' => 85]);
    $lowTrust = User::factory()->create(['reputation_score' => 15]);
    makeFriends($trusted, $lowTrust);
    $trustedAcc = makeAccount($trusted, $game, $gold, 'TrustedOne');
    makeAccount($lowTrust, $game, $gold, 'LowOne');

    $this->actingAs($trusted)->post(route('party.invite'), [
        'user_id' => $lowTrust->id,
        'game_account_id' => $trustedAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
        'trusted_only' => true,
    ]);
    $mixedRepParty = MatchParty::firstOrFail();
    $this->actingAs($lowTrust)->post(route('party.accept', $mixedRepParty));
    $this->actingAs($lowTrust)->post(route('party.ready'));

    // trusted_only automatically cleared on accept; effective_pool is low
    expect($mixedRepParty->fresh()->trusted_only)->toBeFalse();
    $this->actingAs($trusted)->post(route('party.start'))->assertRedirect();
    expect(MatchQueue::where('party_id', $mixedRepParty->id)->pluck('reputation_pool')->unique()->all())
        ->toBe([MatchQueue::POOL_LOW]);

    // Standard solo (60) must NOT match the Low-Trust party
    $stdSolo = User::factory()->create(['reputation_score' => 60]);
    $stdAcc = makeAccount($stdSolo, $game, $gold, 'StdSolo');
    $this->actingAs($stdSolo)->post(route('queue.join'), [
        'game_account_id' => $stdAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
    ]);
    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);

    // Blocked Low-Trust solo (blocked by lowTrust member) must NOT match either
    $blockedLow = User::factory()->create(['reputation_score' => 10]);
    $blockedLowAcc = makeAccount($blockedLow, $game, $gold, 'BlockedLow');
    UserBlock::create(['blocker_id' => $lowTrust->id, 'blocked_id' => $blockedLow->id]);

    $this->actingAs($blockedLow)->post(route('queue.join'), [
        'game_account_id' => $blockedLowAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
    ]);
    expect(Conversation::where('type', Conversation::TYPE_LOBBY)->count())->toBe(0);

    // Unblocked Low-Trust solo DOES match the party
    $cleanLow = User::factory()->create(['reputation_score' => 12]);
    $cleanLowAcc = makeAccount($cleanLow, $game, $gold, 'CleanLow');
    $this->actingAs($cleanLow)->post(route('queue.join'), [
        'game_account_id' => $cleanLowAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 3,
        'mic_required' => false,
    ]);

    $lobby = Conversation::where('type', Conversation::TYPE_LOBBY)->first();
    expect($lobby)->not->toBeNull();
    expect($lobby->users()->pluck('users.id')->sort()->values()->all())
        ->toBe(collect([$trusted->id, $lowTrust->id, $cleanLow->id])->sort()->values()->all());
});

test('blocking a party member cancels active search and removes them from the party', function () {
    $game = Game::create(['name' => 'Valorant', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);

    $alice = User::factory()->create();
    $bob = User::factory()->create();
    makeFriends($alice, $bob);
    $aliceAcc = makeAccount($alice, $game, $gold, 'Alice');
    makeAccount($bob, $game, $gold, 'Bob');

    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $bob->id,
        'game_account_id' => $aliceAcc->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => false,
    ]);
    $party = MatchParty::firstOrFail();
    $this->actingAs($bob)->post(route('party.accept', $party));
    $this->actingAs($bob)->post(route('party.ready'));
    $this->actingAs($alice)->post(route('party.start'));

    expect($party->fresh()->status)->toBe(MatchParty::STATUS_SEARCHING);
    expect(MatchQueue::where('party_id', $party->id)->count())->toBe(2);

    // Alice blocks Bob -> search cancels and Bob is removed from the party
    $this->actingAs($alice)->post(route('blocks.store', $bob))->assertRedirect();

    expect($party->fresh()->status)->toBe(MatchParty::STATUS_FORMING);
    expect(MatchQueue::where('party_id', $party->id)->count())->toBe(0);
    expect(MatchPartyMember::where('party_id', $party->id)->where('user_id', $bob->id)->exists())->toBeFalse();
});

test('launching a party from an active private DM or group chat invites participants and posts a system message', function () {
    $game = Game::create(['name' => 'Valorant', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);

    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob']);
    $charlie = User::factory()->create(['name' => 'Charlie']);
    $outsider = User::factory()->create();

    makeAccount($alice, $game, $gold, 'Alice#1');
    makeAccount($bob, $game, $gold, 'Bob#1');
    makeAccount($charlie, $game, $gold, 'Charlie#1');

    // Permanent 3-person group chat (members don't even need to be friends)
    $group = Conversation::create([
        'type' => Conversation::TYPE_GROUP,
        'game_name' => 'Valorant Trio',
        'status' => Conversation::STATUS_ACTIVE,
    ]);
    $group->users()->attach([$alice->id, $bob->id, $charlie->id]);

    // Outsider cannot launch a party from this chat
    $this->actingAs($outsider)->post(route('party.from-chat', $group))->assertForbidden();

    // Alice launches party from 3-person group -> auto-bumps lobby_size to 5, invites Bob & Charlie, posts system notice
    $this->actingAs($alice)->post(route('party.from-chat', $group), [
        'lobby_size' => 3, // Too small for 3 people -> must auto-bump to 5!
    ])->assertRedirect();

    $party = MatchParty::firstOrFail();
    expect($party->leader_id)->toBe($alice->id);
    expect($party->source_conversation_id)->toBe($group->id);
    expect($party->lobby_size)->toBe(5);
    expect($party->pendingInvites()->pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$bob->id, $charlie->id])->sort()->values()->all());

    $this->assertDatabaseHas('messages', [
        'conversation_id' => $group->id,
        'user_id' => $alice->id,
        'is_system' => true,
    ]);

    // Clean up party so Alice can test private DM & edge cases
    $this->actingAs($alice)->post(route('party.leave'));

    // Blocked private DM is rejected
    $dm = Conversation::create(['type' => Conversation::TYPE_PRIVATE, 'status' => Conversation::STATUS_ACTIVE]);
    $dm->users()->attach([$alice->id, $bob->id]);
    UserBlock::create(['blocker_id' => $alice->id, 'blocked_id' => $bob->id]);

    $this->actingAs($alice)->post(route('party.from-chat', $dm))
        ->assertSessionHasErrors('party');

    UserBlock::where('blocker_id', $alice->id)->delete();

    // Unblocked private DM succeeds
    $this->actingAs($alice)->post(route('party.from-chat', $dm))->assertRedirect();
    expect(MatchParty::where('source_conversation_id', $dm->id)->exists())->toBeTrue();
    $this->actingAs($alice)->post(route('party.leave'));

    // Lobby conversations & 5-person group chats cannot launch parties
    $lobby = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(12),
    ]);
    $lobby->users()->attach([$alice->id, $bob->id]);
    $this->actingAs($alice)->post(route('party.from-chat', $lobby))
        ->assertSessionHasErrors('party');
    $lobby->users()->detach();
    $lobby->delete();

    $fullGroup = Conversation::create(['type' => Conversation::TYPE_GROUP, 'game_name' => 'Full 5', 'status' => Conversation::STATUS_ACTIVE]);
    $extra1 = User::factory()->create();
    $extra2 = User::factory()->create();
    $fullGroup->users()->attach([$alice->id, $bob->id, $charlie->id, $extra1->id, $extra2->id]);

    $this->actingAs($alice)->post(route('party.from-chat', $fullGroup))
        ->assertSessionHasErrors('party');
});

test('sidebar player search browses friends and online players, flags busy users, excludes blocked and banned, and allows inviting non-friends', function () {
    $game = Game::create(['name' => 'Valorant', 'max_party_size' => 5]);
    $gold = Rank::create(['game_id' => $game->id, 'name' => 'Gold', 'weight' => 3]);

    $alice = User::factory()->create(['name' => 'AliceLeader', 'status' => User::STATUS_ONLINE, 'last_seen_at' => now()]);
    $onlineFriend = User::factory()->create(['name' => 'BobFriend', 'status' => User::STATUS_ONLINE, 'last_seen_at' => now()]);
    $onlineStranger = User::factory()->create(['name' => 'CharlieOnline', 'status' => User::STATUS_ONLINE, 'last_seen_at' => now()]);
    $offlineStranger = User::factory()->create(['name' => 'DaveOffline', 'status' => User::STATUS_OFFLINE, 'last_seen_at' => now()]);
    $busyStranger = User::factory()->create(['name' => 'EveBusy', 'status' => User::STATUS_ONLINE, 'last_seen_at' => now()]);
    $blockedUser = User::factory()->create(['name' => 'FrankBlocked', 'status' => User::STATUS_ONLINE, 'last_seen_at' => now()]);
    $bannedUser = User::factory()->create([
        'name' => 'GraceBanned',
        'status' => User::STATUS_ONLINE,
        'last_seen_at' => now(),
        'is_permanently_banned' => true,
    ]);

    makeFriends($alice, $onlineFriend);
    UserBlock::create(['blocker_id' => $alice->id, 'blocked_id' => $blockedUser->id]);

    $aliceAcc = makeAccount($alice, $game, $gold, 'Alice#1');
    $busyAcc = makeAccount($busyStranger, $game, $gold, 'Eve#1');

    // Put EveBusy into solo queue so she is flagged is_busy
    MatchQueue::create([
        'user_id' => $busyStranger->id,
        'game_account_id' => $busyAcc->id,
        'game_id' => $game->id,
        'rank_id' => $gold->id,
        'mood' => 'casual',
        'language' => 'en',
        'lobby_size' => 5,
        'mic_required' => false,
    ]);

    // Empty query -> browse mode shows friends + currently online non-friends (excluding blocked, banned, offline strangers)
    $browse = $this->actingAs($alice)->getJson(route('party.search-players'))->assertOk()->json();
    expect($browse['mode'])->toBe('browse');
    expect(collect($browse['friends'])->pluck('id')->all())->toBe([$onlineFriend->id]);

    $onlineIds = collect($browse['online_players'])->pluck('id')->all();
    expect($onlineIds)->toContain($onlineStranger->id, $busyStranger->id);
    expect($onlineIds)->not->toContain($alice->id, $onlineFriend->id, $offlineStranger->id, $blockedUser->id, $bannedUser->id);

    $eveEntry = collect($browse['online_players'])->firstWhere('id', $busyStranger->id);
    expect($eveEntry['is_busy'])->toBeTrue();

    // Typing a query finds offline non-friend too, while still excluding blocked & banned
    $search = $this->actingAs($alice)->getJson(route('party.search-players', ['query' => 'Dave']))->assertOk()->json();
    expect($search['mode'])->toBe('search');
    expect(collect($search['results'])->pluck('id')->all())->toBe([$offlineStranger->id]);
    expect($search['results'][0]['is_friend'])->toBeFalse();

    $blockedSearch = $this->actingAs($alice)->getJson(route('party.search-players', ['query' => 'Frank']))->assertOk()->json();
    expect($blockedSearch['results'])->toBeEmpty();

    $bannedSearch = $this->actingAs($alice)->getJson(route('party.search-players', ['query' => 'Grace']))->assertOk()->json();
    expect($bannedSearch['results'])->toBeEmpty();

    // Inviting a banned user directly is rejected
    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $bannedUser->id,
        'game_account_id' => $aliceAcc->id,
    ])->assertSessionHasErrors('user_id');

    // Inviting a non-friend player directly succeeds without friendship
    $this->actingAs($alice)->post(route('party.invite'), [
        'user_id' => $onlineStranger->id,
        'game_account_id' => $aliceAcc->id,
    ])->assertRedirect();

    $party = MatchParty::firstOrFail();
    expect($party->pendingInvites()->where('user_id', $onlineStranger->id)->exists())->toBeTrue();

    // Once invited, CharlieOnline no longer appears in Alice's invite search
    $afterInvite = $this->actingAs($alice)->getJson(route('party.search-players', ['query' => 'Charlie']))->assertOk()->json();
    expect($afterInvite['results'])->toBeEmpty();
});
