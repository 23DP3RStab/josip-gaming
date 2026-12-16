<?php

namespace App\Services;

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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartyService
{
    public function __construct(
        private readonly MatchmakingService $matchmakingService,
        private readonly ConversationService $conversationService
    ) {}

    /**
     * Invite any non-blocked, non-banned player (friend or non-friend) into the leader's
     * matchmaking party, creating the party automatically if needed.
     *
     * @param  array{
     *     game_account_id?: ?int,
     *     mood?: ?string,
     *     language?: ?string,
     *     lobby_size?: ?int,
     *     mic_required?: ?bool,
     *     trusted_only?: ?bool,
     *     strict_rank?: ?bool
     * }  $initialFilters
     */
    public function invitePlayer(User $leader, User $invitee, array $initialFilters = []): MatchParty
    {
        if ($leader->id === $invitee->id) {
            throw ValidationException::withMessages([
                'user_id' => 'You cannot invite yourself to a party.',
            ]);
        }

        $this->conversationService->expireOverdueLobbies();

        if ($invitee->isBanned()) {
            throw ValidationException::withMessages([
                'user_id' => 'This player cannot be invited right now.',
            ]);
        }

        if ($leader->hasBlockBetween($invitee)) {
            throw ValidationException::withMessages([
                'user_id' => 'You cannot invite a player while a block is active.',
            ]);
        }

        return DB::transaction(function () use ($leader, $invitee, $initialFilters): MatchParty {
            $existingMembership = $leader->activePartyMembership()->lockForUpdate()->first();

            if ($existingMembership) {
                $party = MatchParty::with('game')->lockForUpdate()->findOrFail($existingMembership->party_id);

                if (! $party->isLeader($leader)) {
                    throw ValidationException::withMessages([
                        'party' => 'Only the party leader can invite players.',
                    ]);
                }

                if ($party->isSearching()) {
                    throw ValidationException::withMessages([
                        'party' => 'Cancel matchmaking search before inviting new players.',
                    ]);
                }
            } else {
                $party = $this->createPartyForLeader($leader, $initialFilters);
            }

            $this->attachInviteToParty($party, $invitee);

            return $party->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    /**
     * Create a matchmaking party directly from an active private DM or permanent group chat
     * (2–4 participants), inviting all available non-blocked chat members and posting a
     * system notice inside the chat.
     *
     * @param  array<string, mixed>  $initialFilters
     * @return array{party: MatchParty, invited_count: int, skipped_names: list<string>}
     */
    public function createFromConversation(User $leader, Conversation $conversation, array $initialFilters = []): array
    {
        abort_unless($conversation->hasParticipant($leader), 403);

        $this->conversationService->expireOverdueLobbies();

        if (! in_array($conversation->type, [Conversation::TYPE_PRIVATE, Conversation::TYPE_GROUP], true)) {
            throw ValidationException::withMessages([
                'party' => 'You can only launch a matchmaking party from a private chat or group chat.',
            ]);
        }

        if ($conversation->isLocked()) {
            throw ValidationException::withMessages([
                'party' => 'This conversation is locked and cannot be used to form a party.',
            ]);
        }

        return DB::transaction(function () use ($leader, $conversation, $initialFilters): array {
            $participants = $conversation->users()->get();

            if ($participants->count() < 2) {
                throw ValidationException::withMessages([
                    'party' => 'There are no other players in this chat to invite.',
                ]);
            }

            if ($participants->count() > MatchParty::MAX_PARTY_MEMBERS) {
                throw ValidationException::withMessages([
                    'party' => 'This chat already has more than 4 players — a matchmaking party can hold at most 4 players.',
                ]);
            }

            $others = $participants->reject(fn (User $u) => $u->id === $leader->id)->values();

            if ($conversation->type === Conversation::TYPE_PRIVATE) {
                /** @var ?User $other */
                $other = $others->first();
                if ($other && $leader->hasBlockBetween($other)) {
                    throw ValidationException::withMessages([
                        'party' => 'Cannot form a matchmaking party while a block is active.',
                    ]);
                }
            }

            // Determine which other chat members are eligible & currently available
            $eligibleInvitees = [];
            $skippedNames = [];

            foreach ($others as $candidate) {
                if ($leader->hasBlockBetween($candidate)) {
                    $skippedNames[] = $candidate->name;

                    continue;
                }

                $blockedByOtherEligible = false;
                foreach ($eligibleInvitees as $picked) {
                    if ($candidate->hasBlockBetween($picked)) {
                        $blockedByOtherEligible = true;
                        break;
                    }
                }

                if ($blockedByOtherEligible || ! $this->isUserAvailableForParty($candidate)) {
                    $skippedNames[] = $candidate->name;

                    continue;
                }

                $eligibleInvitees[] = $candidate;
            }

            if (count($eligibleInvitees) === 0) {
                throw ValidationException::withMessages([
                    'party' => 'No other players in this chat are currently available to join a party.',
                ]);
            }

            $party = $this->createPartyForLeader($leader, $initialFilters);
            $maxMembers = $this->maxMembersForGame($party->game);

            if (1 + count($eligibleInvitees) > $maxMembers) {
                throw ValidationException::withMessages([
                    'party' => "{$party->game->name} supports at most {$maxMembers} players in a matchmaking party.",
                ]);
            }

            $party->update(['source_conversation_id' => $conversation->id]);

            foreach ($eligibleInvitees as $invitee) {
                $this->attachInviteToParty($party, $invitee);
            }

            $party->refresh();

            $conversation->messages()->create([
                'user_id' => $leader->id,
                'message_text' => "{$leader->name} started a matchmaking party for {$party->game->name} ({$party->lobby_size} Players). Check the matchmaking sidebar to accept and ready up!",
                'is_system' => true,
            ]);

            $conversation->users()->updateExistingPivot($leader->id, [
                'last_read_at' => now(),
            ]);

            return [
                'party' => $party->fresh(['game', 'members.user', 'members.gameAccount.rank']),
                'invited_count' => count($eligibleInvitees),
                'skipped_names' => $skippedNames,
            ];
        });
    }

    public function acceptInvite(User $user, MatchParty $party): MatchParty
    {
        $this->conversationService->expireOverdueLobbies();

        return DB::transaction(function () use ($user, $party): MatchParty {
            $lockedParty = MatchParty::with('game')->lockForUpdate()->findOrFail($party->id);

            $membership = MatchPartyMember::query()
                ->where('party_id', $lockedParty->id)
                ->where('user_id', $user->id)
                ->where('invite_status', MatchPartyMember::INVITE_INVITED)
                ->lockForUpdate()
                ->first();

            if (! $membership) {
                throw ValidationException::withMessages([
                    'party' => 'This party invite is no longer valid.',
                ]);
            }

            if ($lockedParty->isSearching()) {
                throw ValidationException::withMessages([
                    'party' => 'This party is currently searching for a match.',
                ]);
            }

            $this->ensureUserAvailableForParty($user, $lockedParty->id);

            $acceptedMembers = $lockedParty->acceptedMembers()->with('user')->get();

            foreach ($acceptedMembers as $existing) {
                if ($existing->user && $user->hasBlockBetween($existing->user)) {
                    throw ValidationException::withMessages([
                        'party' => 'You cannot join this party because a block is active with a member.',
                    ]);
                }
            }

            $maxMembers = $this->maxMembersForGame($lockedParty->game);
            if ($acceptedMembers->count() >= $maxMembers) {
                throw ValidationException::withMessages([
                    'party' => 'This party is already full.',
                ]);
            }

            $autoAccount = $user->gameAccounts()
                ->where('game_id', $lockedParty->game_id)
                ->orderBy('id')
                ->first();

            $membership->update([
                'invite_status' => MatchPartyMember::INVITE_ACCEPTED,
                'game_account_id' => $autoAccount?->id,
                'is_ready' => false,
            ]);

            // Remove any other pending invites for this user so they stay cleanly in one party
            MatchPartyMember::query()
                ->where('user_id', $user->id)
                ->where('invite_status', MatchPartyMember::INVITE_INVITED)
                ->where('party_id', '!=', $lockedParty->id)
                ->delete();

            $this->reconcilePartyConstraints($lockedParty);

            return $lockedParty->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    public function declineInvite(User $user, MatchParty $party): void
    {
        MatchPartyMember::query()
            ->where('party_id', $party->id)
            ->where('user_id', $user->id)
            ->where('invite_status', MatchPartyMember::INVITE_INVITED)
            ->delete();
    }

    /**
     * Update party filters (leader only). Resets non-leader Ready states so everyone
     * explicitly confirms the updated settings before searching.
     *
     * @param  array{
     *     game_account_id: int,
     *     mood: string,
     *     language: string,
     *     lobby_size: int,
     *     mic_required: bool,
     *     trusted_only?: bool,
     *     strict_rank?: bool
     * }  $validated
     */
    public function updateFilters(User $leader, array $validated): MatchParty
    {
        return DB::transaction(function () use ($leader, $validated): MatchParty {
            $membership = $leader->activePartyMembership()->lockForUpdate()->first();
            if (! $membership) {
                throw ValidationException::withMessages([
                    'party' => 'You are not in an active party.',
                ]);
            }

            $party = MatchParty::with('game')->lockForUpdate()->findOrFail($membership->party_id);

            if (! $party->isLeader($leader)) {
                throw ValidationException::withMessages([
                    'party' => 'Only the party leader can change matchmaking filters.',
                ]);
            }

            if ($party->isSearching()) {
                throw ValidationException::withMessages([
                    'party' => 'Cancel the active search before changing party filters.',
                ]);
            }

            /** @var GameAccount $leaderAccount */
            $leaderAccount = $leader->gameAccounts()
                ->with('game')
                ->findOrFail($validated['game_account_id']);

            $game = $leaderAccount->game;
            if (! $game || $game->max_party_size < 3) {
                throw ValidationException::withMessages([
                    'game_account_id' => 'Party matchmaking requires a game supporting at least 3 players.',
                ]);
            }

            $acceptedMembers = $party->acceptedMembers()->with(['user', 'gameAccount'])->get();
            $acceptedCount = $acceptedMembers->count();
            $lobbySize = (int) $validated['lobby_size'];

            if ($lobbySize > $game->max_party_size) {
                throw ValidationException::withMessages([
                    'lobby_size' => "Maximum party size for {$game->name} is {$game->max_party_size}.",
                ]);
            }

            if ($lobbySize <= $acceptedCount) {
                throw ValidationException::withMessages([
                    'lobby_size' => 'Lobby size must be larger than your current party size.',
                ]);
            }

            $gameChanged = (int) $party->game_id !== (int) $game->id;
            $membership->update([
                'game_account_id' => $leaderAccount->id,
                'is_ready' => true,
            ]);

            if ($gameChanged) {
                foreach ($acceptedMembers as $member) {
                    if ($member->user_id === $leader->id) {
                        continue;
                    }
                    $fallbackAccount = GameAccount::query()
                        ->where('user_id', $member->user_id)
                        ->where('game_id', $game->id)
                        ->orderBy('id')
                        ->first();

                    $member->update([
                        'game_account_id' => $fallbackAccount?->id,
                        'is_ready' => false,
                    ]);
                }
            } else {
                // Any filter update resets non-leader Ready states
                MatchPartyMember::query()
                    ->where('party_id', $party->id)
                    ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED)
                    ->where('user_id', '!=', $leader->id)
                    ->update(['is_ready' => false]);
            }

            $freshAccepted = $party->acceptedMembers()->with(['user', 'gameAccount.rank'])->get();
            $allTrusted = $freshAccepted->every(fn (MatchPartyMember $m) => $m->user?->isTrusted() ?? false);
            $trustedOnlyRequested = (bool) ($validated['trusted_only'] ?? false);

            if ($trustedOnlyRequested && ! $allTrusted) {
                throw ValidationException::withMessages([
                    'trusted_only' => 'Trusted-Only matchmaking requires every party member to have 75+ reputation.',
                ]);
            }

            $isMixedRank = $this->computeIsMixedRank($freshAccepted);
            $strictRankRequested = (bool) ($validated['strict_rank'] ?? false);

            $party->update([
                'game_id' => $game->id,
                'mood' => $validated['mood'],
                'language' => $validated['language'],
                'lobby_size' => $lobbySize,
                'mic_required' => (bool) $validated['mic_required'],
                'trusted_only' => $trustedOnlyRequested && $allTrusted,
                'strict_rank' => $strictRankRequested && ! $isMixedRank,
            ]);

            return $party->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    public function updateMemberAccount(User $user, int $gameAccountId): MatchParty
    {
        return DB::transaction(function () use ($user, $gameAccountId): MatchParty {
            $membership = $user->activePartyMembership()->lockForUpdate()->first();
            if (! $membership) {
                throw ValidationException::withMessages([
                    'party' => 'You are not in an active party.',
                ]);
            }

            $party = MatchParty::lockForUpdate()->findOrFail($membership->party_id);

            if ($party->isSearching()) {
                throw ValidationException::withMessages([
                    'party' => 'Cancel the active search before switching game accounts.',
                ]);
            }

            $account = $user->gameAccounts()
                ->where('id', $gameAccountId)
                ->where('game_id', $party->game_id)
                ->first();

            if (! $account) {
                throw ValidationException::withMessages([
                    'game_account_id' => 'Selected account does not belong to the party game.',
                ]);
            }

            $membership->update([
                'game_account_id' => $account->id,
                'is_ready' => $party->isLeader($user),
            ]);

            $this->reconcilePartyConstraints($party);

            return $party->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    public function toggleReady(User $user): MatchParty
    {
        $this->conversationService->expireOverdueLobbies();

        return DB::transaction(function () use ($user): MatchParty {
            $membership = $user->activePartyMembership()->lockForUpdate()->first();
            if (! $membership) {
                throw ValidationException::withMessages([
                    'party' => 'You are not in an active party.',
                ]);
            }

            $party = MatchParty::lockForUpdate()->findOrFail($membership->party_id);

            if ($party->isSearching()) {
                throw ValidationException::withMessages([
                    'party' => 'Cannot change Ready state while searching.',
                ]);
            }

            $nextReady = ! $membership->is_ready;

            if ($nextReady) {
                $account = $membership->game_account_id
                    ? GameAccount::where('id', $membership->game_account_id)
                        ->where('user_id', $user->id)
                        ->where('game_id', $party->game_id)
                        ->first()
                    : null;

                if (! $account) {
                    throw ValidationException::withMessages([
                        'game_account_id' => 'Link a game account for this game in Settings before readying up.',
                    ]);
                }

                if ($this->userHasActiveLobby($user) || $user->matchQueue()->whereNull('party_id')->exists()) {
                    throw ValidationException::withMessages([
                        'party' => 'Leave your active lobby or solo queue before readying up.',
                    ]);
                }
            }

            $membership->update(['is_ready' => $nextReady]);

            return $party->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    public function kickMember(User $leader, User $target): ?MatchParty
    {
        return DB::transaction(function () use ($leader, $target): ?MatchParty {
            $leaderMembership = $leader->activePartyMembership()->lockForUpdate()->first();
            if (! $leaderMembership) {
                throw ValidationException::withMessages([
                    'party' => 'You are not in an active party.',
                ]);
            }

            $party = MatchParty::with('game')->lockForUpdate()->findOrFail($leaderMembership->party_id);

            if (! $party->isLeader($leader)) {
                throw ValidationException::withMessages([
                    'party' => 'Only the party leader can remove members or cancel invites.',
                ]);
            }

            if ($leader->id === $target->id) {
                throw ValidationException::withMessages([
                    'user_id' => 'Use Leave Party to leave your own party.',
                ]);
            }

            $targetRow = MatchPartyMember::query()
                ->where('party_id', $party->id)
                ->where('user_id', $target->id)
                ->first();

            if (! $targetRow) {
                return $party;
            }

            $wasAccepted = $targetRow->isAccepted();

            if ($party->isSearching()) {
                MatchQueue::where('party_id', $party->id)->delete();
                $party->update(['status' => MatchParty::STATUS_FORMING]);
            }

            $targetRow->delete();

            if ($wasAccepted) {
                MatchPartyMember::query()
                    ->where('party_id', $party->id)
                    ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED)
                    ->where('user_id', '!=', $leader->id)
                    ->update(['is_ready' => false]);

                $this->reconcilePartyConstraints($party);
            }

            return $party->fresh(['game', 'members.user', 'members.gameAccount.rank']);
        });
    }

    public function leaveParty(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $membership = $user->activePartyMembership()->lockForUpdate()->first();
            if (! $membership) {
                return;
            }

            $party = MatchParty::with('game')->lockForUpdate()->find($membership->party_id);
            if (! $party) {
                $membership->delete();

                return;
            }

            $this->removeAcceptedMemberFromParty($party, $membership);
        });
    }

    /**
     * Automatically clean up shared party memberships/invites when one user blocks another.
     */
    public function handleBlockBetween(User $blocker, User $blocked): void
    {
        $sharedPartyIds = MatchPartyMember::query()
            ->whereIn('user_id', [$blocker->id, $blocked->id])
            ->select('party_id')
            ->groupBy('party_id')
            ->havingRaw('COUNT(DISTINCT user_id) = 2')
            ->pluck('party_id');

        foreach ($sharedPartyIds as $partyId) {
            $party = MatchParty::with('game')->lockForUpdate()->find($partyId);
            if (! $party) {
                continue;
            }

            $rows = MatchPartyMember::query()
                ->where('party_id', $party->id)
                ->whereIn('user_id', [$blocker->id, $blocked->id])
                ->get()
                ->keyBy('user_id');

            $blockerRow = $rows->get($blocker->id);
            $blockedRow = $rows->get($blocked->id);

            if (! $blockerRow || ! $blockedRow) {
                continue;
            }

            // If either is only a pending invite, remove the invite cleanly
            if (! $blockedRow->isAccepted()) {
                $blockedRow->delete();

                continue;
            }

            if (! $blockerRow->isAccepted()) {
                $blockerRow->delete();

                continue;
            }

            // Both accepted: remove the non-leader (prefer removing the blocked user if blocker is leader)
            $rowToRemove = $party->isLeader($blocked) ? $blockerRow : $blockedRow;
            $this->removeAcceptedMemberFromParty($party, $rowToRemove);
        }
    }

    /**
     * Validate readiness and enqueue all accepted party members as one matchmaking unit.
     */
    public function startSearch(User $leader): ?Conversation
    {
        $this->conversationService->expireOverdueLobbies();

        return DB::transaction(function () use ($leader): ?Conversation {
            $membership = $leader->activePartyMembership()->lockForUpdate()->first();
            if (! $membership) {
                throw ValidationException::withMessages([
                    'party' => 'You are not in an active party.',
                ]);
            }

            $party = MatchParty::with('game')->lockForUpdate()->findOrFail($membership->party_id);

            if (! $party->isLeader($leader)) {
                throw ValidationException::withMessages([
                    'party' => 'Only the party leader can start matchmaking.',
                ]);
            }

            if ($party->isSearching()) {
                return null;
            }

            if ($party->pendingInvites()->exists()) {
                throw ValidationException::withMessages([
                    'party' => 'Wait for pending invites to respond or cancel them before starting matchmaking.',
                ]);
            }

            $acceptedMembers = $party->acceptedMembers()
                ->with(['user', 'gameAccount.rank'])
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            if ($acceptedMembers->count() < 2) {
                throw ValidationException::withMessages([
                    'party' => 'At least 2 accepted members are required to queue as a party.',
                ]);
            }

            if ($party->lobby_size <= $acceptedMembers->count() || $party->lobby_size > $party->game->max_party_size) {
                throw ValidationException::withMessages([
                    'lobby_size' => 'Selected lobby size is invalid for your current party size.',
                ]);
            }

            $memberIds = [];
            foreach ($acceptedMembers as $member) {
                $memberUser = $member->user;
                if (! $memberUser) {
                    throw ValidationException::withMessages(['party' => 'Invalid party member.']);
                }

                if (! $member->gameAccount || (int) $member->gameAccount->game_id !== (int) $party->game_id) {
                    throw ValidationException::withMessages([
                        'party' => "{$memberUser->name} must select a {$party->game->name} profile before starting.",
                    ]);
                }

                if (! $member->is_ready) {
                    throw ValidationException::withMessages([
                        'party' => "{$memberUser->name} is not ready yet.",
                    ]);
                }

                if ($this->userHasActiveLobby($memberUser)) {
                    throw ValidationException::withMessages([
                        'party' => "{$memberUser->name} is already in an active match lobby.",
                    ]);
                }

                if ($memberUser->matchQueue()->whereNull('party_id')->exists()) {
                    throw ValidationException::withMessages([
                        'party' => "{$memberUser->name} is currently in a solo queue.",
                    ]);
                }

                $memberIds[] = $memberUser->id;
            }

            $hasInternalBlock = UserBlock::query()
                ->whereIn('blocker_id', $memberIds)
                ->whereIn('blocked_id', $memberIds)
                ->exists();

            if ($hasInternalBlock) {
                throw ValidationException::withMessages([
                    'party' => 'Cannot start matchmaking while two party members have blocked each other.',
                ]);
            }

            $effectiveRank = $this->resolveEffectiveRank($party->game_id, $acceptedMembers);
            if (! $effectiveRank) {
                throw ValidationException::withMessages([
                    'party' => 'Could not determine an effective rank for this party.',
                ]);
            }

            $effectivePool = $this->resolveEffectivePool($party, $acceptedMembers);
            $isMixedRank = $this->computeIsMixedRank($acceptedMembers);
            $effectiveStrictRank = (bool) $party->strict_rank && ! $isMixedRank;

            return $this->matchmakingService->joinPartyQueue(
                $party,
                $acceptedMembers,
                $effectiveRank,
                $effectivePool,
                $effectiveStrictRank
            );
        });
    }

    /**
     * Build lightweight serialized party & pending-invite state for Inertia shared auth props.
     *
     * @return array{activeParty: ?array<string, mixed>, partyInvites: list<array<string, mixed>>}
     */
    public function getSidebarPartyData(User $user): array
    {
        $activeMembership = $user->activePartyMembership()
            ->with([
                'party.game',
                'party.members' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
                'party.members.user:id,name,reputation_score,status,last_seen_at',
                'party.members.gameAccount.rank:id,game_id,name,weight',
            ])
            ->first();

        $activeParty = $activeMembership?->party
            ? $this->serializeActiveParty($activeMembership->party, $user)
            : null;

        $pendingInvites = $user->pendingPartyInvites()
            ->with([
                'party.leader:id,name',
                'party.game:id,name',
                'party.acceptedMembers:id,party_id,user_id',
            ])
            ->latest('created_at')
            ->get()
            ->filter(fn (MatchPartyMember $invite) => $invite->party !== null && ! $invite->party->isSearching())
            ->map(fn (MatchPartyMember $invite): array => [
                'party_id' => $invite->party->id,
                'leader_id' => $invite->party->leader_id,
                'leader_name' => $invite->party->leader?->name ?? 'Player',
                'game_id' => $invite->party->game_id,
                'game_name' => $invite->party->game?->name ?? 'Game',
                'mood' => $invite->party->mood,
                'language' => $invite->party->language,
                'lobby_size' => (int) $invite->party->lobby_size,
                'accepted_count' => $invite->party->acceptedMembers->count(),
                'created_at' => $invite->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'activeParty' => $activeParty,
            'partyInvites' => $pendingInvites,
        ];
    }

    /**
     * Search or browse players that $viewer can invite to a matchmaking party.
     * Empty query returns accepted friends (Online -> DND -> Offline) plus currently online
     * non-friend players; non-empty query searches both friends and non-friends by name.
     *
     * @return array{
     *     mode: string,
     *     friends: list<array<string, mixed>>,
     *     online_players: list<array<string, mixed>>,
     *     results: list<array<string, mixed>>
     * }
     */
    public function searchInviteCandidates(User $viewer, string $query = ''): array
    {
        $this->conversationService->expireOverdueLobbies();

        $trimmed = trim($query);
        $excludedIds = array_merge([$viewer->id], $viewer->blockedRelationUserIds());

        $activeMembership = $viewer->activePartyMembership()->first();
        if ($activeMembership) {
            $partyUserIds = MatchPartyMember::query()
                ->where('party_id', $activeMembership->party_id)
                ->pluck('user_id')
                ->all();
            $excludedIds = array_merge($excludedIds, $partyUserIds);
        }
        $excludedIds = array_values(array_unique(array_map('intval', $excludedIds)));

        $friendIds = Friendship::query()
            ->where('status', Friendship::STATUS_ACCEPTED)
            ->where(function ($q) use ($viewer): void {
                $q->where('user_id', $viewer->id)->orWhere('friend_id', $viewer->id);
            })
            ->get(['user_id', 'friend_id'])
            ->map(fn (Friendship $f): int => (int) ($f->user_id === $viewer->id ? $f->friend_id : $f->user_id))
            ->unique()
            ->values()
            ->all();

        $friendSet = array_flip($friendIds);
        $now = now();
        $presenceCutoff = $now->copy()->subMinutes(User::PRESENCE_TIMEOUT_MINUTES);

        $notBanned = static function ($q) use ($now): void {
            $q->where('is_permanently_banned', false)
                ->where(function ($b) use ($now): void {
                    $b->whereNull('banned_until')->orWhere('banned_until', '<=', $now);
                });
        };

        $columns = ['id', 'name', 'status', 'last_seen_at', 'reputation_score'];

        if ($trimmed === '') {
            $eligibleFriendIds = array_values(array_diff($friendIds, $excludedIds));

            $friendUsers = count($eligibleFriendIds) > 0
                ? User::query()->whereIn('id', $eligibleFriendIds)->where($notBanned)->get($columns)
                : collect();

            $onlineOtherUsers = User::query()
                ->whereNotIn('id', array_values(array_unique(array_merge($excludedIds, $friendIds))))
                ->where($notBanned)
                ->where('status', User::STATUS_ONLINE)
                ->where('last_seen_at', '>=', $presenceCutoff)
                ->orderBy('name')
                ->limit(12)
                ->get($columns);

            $busySet = $this->resolveBusyUserIdSet(
                $friendUsers->pluck('id')->merge($onlineOtherUsers->pluck('id'))->all()
            );

            $serializedFriends = $this->sortAndFormatCandidates($friendUsers, $friendSet, $busySet, 8);
            $serializedOnline = $this->sortAndFormatCandidates($onlineOtherUsers, $friendSet, $busySet, 6);

            return [
                'mode' => 'browse',
                'friends' => $serializedFriends,
                'online_players' => $serializedOnline,
                'results' => [],
            ];
        }

        $matchedUsers = User::query()
            ->where('name', 'LIKE', "%{$trimmed}%")
            ->whereNotIn('id', $excludedIds)
            ->where($notBanned)
            ->orderBy('name')
            ->limit(20)
            ->get($columns);

        $busySet = $this->resolveBusyUserIdSet($matchedUsers->pluck('id')->all());
        $serializedResults = $this->sortAndFormatCandidates($matchedUsers, $friendSet, $busySet, 10, true);

        return [
            'mode' => 'search',
            'friends' => [],
            'online_players' => [],
            'results' => $serializedResults,
        ];
    }

    /**
     * @param  list<int|string>  $userIds
     * @return array<int, true>
     */
    private function resolveBusyUserIdSet(array $userIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        if (count($ids) === 0) {
            return [];
        }

        $inQueue = MatchQueue::query()->whereIn('user_id', $ids)->pluck('user_id')->all();

        $inParty = MatchPartyMember::query()
            ->whereIn('user_id', $ids)
            ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED)
            ->pluck('user_id')
            ->all();

        $inLobby = DB::table('conversation_user')
            ->join('conversations', 'conversations.id', '=', 'conversation_user.conversation_id')
            ->whereIn('conversation_user.user_id', $ids)
            ->where('conversations.type', Conversation::TYPE_LOBBY)
            ->where('conversations.status', Conversation::STATUS_ACTIVE)
            ->where(function ($q): void {
                $q->whereNull('conversations.expires_at')
                    ->orWhere('conversations.expires_at', '>', now());
            })
            ->pluck('conversation_user.user_id')
            ->all();

        $busy = [];
        foreach (array_merge($inQueue, $inParty, $inLobby) as $id) {
            $busy[(int) $id] = true;
        }

        return $busy;
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  array<int, mixed>  $friendSet
     * @param  array<int, true>  $busySet
     * @return list<array<string, mixed>>
     */
    private function sortAndFormatCandidates(
        Collection $users,
        array $friendSet,
        array $busySet,
        int $limit,
        bool $prioritizeFriends = false
    ): array {
        $statusWeight = [
            User::STATUS_ONLINE => 0,
            User::STATUS_DND => 1,
            User::STATUS_OFFLINE => 2,
        ];

        return $users
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'status' => $u->effectiveStatus(),
                'is_friend' => isset($friendSet[$u->id]),
                'is_busy' => isset($busySet[$u->id]),
                'reputation_score' => (int) ($u->reputation_score ?? User::REPUTATION_DEFAULT),
                'reputation_tier' => $u->reputationTier(),
            ])
            ->sortBy([
                fn (array $a, array $b): int => $prioritizeFriends ? (($a['is_friend'] ? 0 : 1) <=> ($b['is_friend'] ? 0 : 1)) : 0,
                fn (array $a, array $b): int => ($statusWeight[$a['status']] ?? 2) <=> ($statusWeight[$b['status']] ?? 2),
                fn (array $a, array $b): int => ($a['is_busy'] ? 1 : 0) <=> ($b['is_busy'] ? 1 : 0),
                fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']),
            ])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeActiveParty(MatchParty $party, User $viewer): array
    {
        $members = $party->members;
        $accepted = $members->where('invite_status', MatchPartyMember::INVITE_ACCEPTED)->values();
        $pending = $members->where('invite_status', MatchPartyMember::INVITE_INVITED)->values();

        $effectiveRank = $this->resolveEffectiveRank($party->game_id, $accepted);
        $hasLowTrust = $accepted->contains(fn (MatchPartyMember $m) => $m->user?->isLowTrust() ?? false);
        $allTrusted = $accepted->isNotEmpty() && $accepted->every(fn (MatchPartyMember $m) => $m->user?->isTrusted() ?? false);
        $isMixedRank = $this->computeIsMixedRank($accepted);
        $effectivePool = $this->resolveEffectivePool($party, $accepted);
        $maxMembers = $this->maxMembersForGame($party->game);

        $allHaveAccount = $accepted->every(
            fn (MatchPartyMember $m) => $m->gameAccount !== null && (int) $m->gameAccount->game_id === (int) $party->game_id
        );
        $allReady = $accepted->every(fn (MatchPartyMember $m) => (bool) $m->is_ready);

        $startBlockReason = null;
        if ($pending->isNotEmpty()) {
            $startBlockReason = 'pending_invites';
        } elseif ($accepted->count() < 2) {
            $startBlockReason = 'needs_member';
        } elseif ($party->lobby_size <= $accepted->count()) {
            $startBlockReason = 'lobby_too_small';
        } elseif (! $allHaveAccount) {
            $startBlockReason = 'missing_account';
        } elseif (! $allReady) {
            $startBlockReason = 'not_ready';
        }

        $serializedMembers = $members->map(function (MatchPartyMember $m) use ($party): array {
            $hasValidAccount = $m->gameAccount !== null && (int) $m->gameAccount->game_id === (int) $party->game_id;

            return [
                'user_id' => $m->user_id,
                'name' => $m->user?->name ?? 'Player',
                'status' => $m->user?->effectiveStatus() ?? User::STATUS_OFFLINE,
                'reputation_score' => (int) ($m->user?->reputation_score ?? User::REPUTATION_DEFAULT),
                'reputation_tier' => $m->user?->reputationTier() ?? User::TIER_GOOD,
                'invite_status' => $m->invite_status,
                'is_leader' => (int) $party->leader_id === (int) $m->user_id,
                'is_ready' => (bool) $m->is_ready,
                'game_account_id' => $hasValidAccount ? $m->game_account_id : null,
                'rank_id' => $hasValidAccount ? $m->gameAccount?->rank_id : null,
                'rank_name' => $hasValidAccount ? $m->gameAccount?->rank?->name : null,
                'in_game_name' => $hasValidAccount ? $m->gameAccount?->in_game_name : null,
                'has_account_for_game' => $hasValidAccount,
            ];
        })->values()->all();

        $myMember = collect($serializedMembers)->firstWhere('user_id', $viewer->id);

        return [
            'id' => $party->id,
            'leader_id' => $party->leader_id,
            'is_leader' => $party->isLeader($viewer),
            'status' => $party->status,
            'game_id' => $party->game_id,
            'game_name' => $party->game?->name ?? 'Game',
            'max_party_size' => (int) ($party->game?->max_party_size ?? 5),
            'mood' => $party->mood,
            'language' => $party->language,
            'lobby_size' => (int) $party->lobby_size,
            'mic_required' => (bool) $party->mic_required,
            'trusted_only' => (bool) $party->trusted_only,
            'strict_rank' => (bool) $party->strict_rank && ! $isMixedRank,
            'effective_rank_id' => $effectiveRank?->id,
            'effective_rank_name' => $effectiveRank?->name,
            'effective_pool' => $effectivePool,
            'has_low_trust_member' => $hasLowTrust,
            'all_trusted_members' => $allTrusted,
            'is_mixed_rank' => $isMixedRank,
            'can_use_strict_rank' => ! $isMixedRank,
            'max_members' => $maxMembers,
            'accepted_count' => $accepted->count(),
            'pending_count' => $pending->count(),
            'can_start_search' => $party->isLeader($viewer) && ! $party->isSearching() && $startBlockReason === null,
            'start_block_reason' => $startBlockReason,
            'members' => $serializedMembers,
            'my_member' => $myMember,
        ];
    }

    /**
     * @param  array<string, mixed>  $initialFilters
     */
    private function createPartyForLeader(User $leader, array $initialFilters): MatchParty
    {
        $this->ensureUserAvailableForParty($leader);

        $accountId = $initialFilters['game_account_id'] ?? null;
        $leaderAccount = $accountId
            ? $leader->gameAccounts()->with('game')->find($accountId)
            : (
                $leader->gameAccounts()
                    ->with('game')
                    ->whereHas('game', fn ($q) => $q->where('max_party_size', '>=', 3))
                    ->orderBy('id')
                    ->first()
                ?? $leader->gameAccounts()->with('game')->orderBy('id')->first()
            );

        if (! $leaderAccount || ! $leaderAccount->game) {
            throw ValidationException::withMessages([
                'game_account_id' => 'Add a game identity in Settings before forming a matchmaking party.',
            ]);
        }

        $game = $leaderAccount->game;
        if ($game->max_party_size < 3) {
            throw ValidationException::withMessages([
                'game_account_id' => 'Party matchmaking requires a game supporting at least 3 players.',
            ]);
        }

        $requestedSize = (int) ($initialFilters['lobby_size'] ?? 5);
        $validSizes = array_values(array_filter(
            MatchQueue::LOBBY_SIZES,
            static fn (int $s): bool => $s >= 3 && $s <= $game->max_party_size
        ));

        $lobbySize = in_array($requestedSize, $validSizes, true)
            ? $requestedSize
            : ($validSizes[count($validSizes) - 1] ?? 3);

        $mood = in_array($initialFilters['mood'] ?? '', MatchQueue::MOODS, true)
            ? (string) $initialFilters['mood']
            : 'casual';
        $language = in_array($initialFilters['language'] ?? '', MatchQueue::LANGUAGES, true)
            ? (string) $initialFilters['language']
            : 'en';
        $trustedOnly = (bool) ($initialFilters['trusted_only'] ?? false) && $leader->isTrusted();

        $party = MatchParty::create([
            'leader_id' => $leader->id,
            'game_id' => $game->id,
            'mood' => $mood,
            'language' => $language,
            'lobby_size' => $lobbySize,
            'mic_required' => (bool) ($initialFilters['mic_required'] ?? false),
            'trusted_only' => $trustedOnly,
            'strict_rank' => (bool) ($initialFilters['strict_rank'] ?? false),
            'status' => MatchParty::STATUS_FORMING,
        ]);

        MatchPartyMember::create([
            'party_id' => $party->id,
            'user_id' => $leader->id,
            'game_account_id' => $leaderAccount->id,
            'invite_status' => MatchPartyMember::INVITE_ACCEPTED,
            'is_ready' => true,
        ]);

        // Clear any pending invites the new leader had from other parties
        MatchPartyMember::query()
            ->where('user_id', $leader->id)
            ->where('invite_status', MatchPartyMember::INVITE_INVITED)
            ->where('party_id', '!=', $party->id)
            ->delete();

        $party->setRelation('game', $game);

        return $party;
    }

    private function attachInviteToParty(MatchParty $party, User $invitee): void
    {
        $existingMembers = $party->members()->with('user')->get();

        if ($existingMembers->contains('user_id', $invitee->id)) {
            throw ValidationException::withMessages([
                'user_id' => "{$invitee->name} is already in or invited to this party.",
            ]);
        }

        foreach ($existingMembers as $member) {
            if ($member->user && $invitee->hasBlockBetween($member->user)) {
                throw ValidationException::withMessages([
                    'user_id' => "Cannot invite {$invitee->name} due to an active block with a party member.",
                ]);
            }
        }

        $this->ensureUserAvailableForParty($invitee, $party->id);

        $maxMembers = $this->maxMembersForGame($party->game);
        if ($existingMembers->count() >= $maxMembers) {
            throw ValidationException::withMessages([
                'user_id' => "Your party already has the maximum of {$maxMembers} players/invites for {$party->game->name}.",
            ]);
        }

        MatchPartyMember::create([
            'party_id' => $party->id,
            'user_id' => $invitee->id,
            'game_account_id' => null,
            'invite_status' => MatchPartyMember::INVITE_INVITED,
            'is_ready' => false,
        ]);

        // Auto-bump lobby_size if incoming slot would fill or exceed current lobby_size
        $projectedCount = $existingMembers->count() + 1;
        if ($party->lobby_size <= $projectedCount) {
            $nextSize = $this->smallestValidLobbySize($projectedCount, $party->game->max_party_size);
            if ($nextSize !== null) {
                $party->update(['lobby_size' => $nextSize]);
            }
        }
    }

    private function removeAcceptedMemberFromParty(MatchParty $party, MatchPartyMember $membership): void
    {
        if ($party->isSearching()) {
            MatchQueue::where('party_id', $party->id)->delete();
            $party->update(['status' => MatchParty::STATUS_FORMING]);
        }

        $leavingUserId = (int) $membership->user_id;
        $membership->delete();

        $remainingAccepted = $party->acceptedMembers()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($remainingAccepted->isEmpty()) {
            $party->delete();

            return;
        }

        if ((int) $party->leader_id === $leavingUserId) {
            /** @var MatchPartyMember $newLeaderMember */
            $newLeaderMember = $remainingAccepted->first();
            $party->update(['leader_id' => $newLeaderMember->user_id]);

            $newLeaderHasAccount = $newLeaderMember->game_account_id !== null;
            $newLeaderMember->update(['is_ready' => $newLeaderHasAccount]);

            MatchPartyMember::query()
                ->where('party_id', $party->id)
                ->where('invite_status', MatchPartyMember::INVITE_ACCEPTED)
                ->where('user_id', '!=', $newLeaderMember->user_id)
                ->update(['is_ready' => false]);
        }

        $this->reconcilePartyConstraints($party);
    }

    private function reconcilePartyConstraints(MatchParty $party): void
    {
        $accepted = $party->acceptedMembers()->with(['user', 'gameAccount.rank'])->get();
        $updates = [];

        $allTrusted = $accepted->isNotEmpty()
            && $accepted->every(fn (MatchPartyMember $m) => $m->user?->isTrusted() ?? false);
        if ($party->trusted_only && ! $allTrusted) {
            $updates['trusted_only'] = false;
        }

        if ($party->strict_rank && $this->computeIsMixedRank($accepted)) {
            $updates['strict_rank'] = false;
        }

        if ($party->lobby_size <= $accepted->count()) {
            $nextSize = $this->smallestValidLobbySize($accepted->count(), (int) ($party->game?->max_party_size ?? 5));
            if ($nextSize !== null) {
                $updates['lobby_size'] = $nextSize;
            }
        }

        if (count($updates) > 0) {
            $party->update($updates);
        }
    }

    /**
     * @param  Collection<int, MatchPartyMember>  $acceptedMembers
     */
    private function resolveEffectiveRank(int $gameId, Collection $acceptedMembers): ?Rank
    {
        $weights = $acceptedMembers
            ->map(fn (MatchPartyMember $m) => $m->gameAccount && (int) $m->gameAccount->game_id === $gameId ? $m->gameAccount->rank?->weight : null)
            ->filter(static fn ($w) => $w !== null)
            ->values();

        if ($weights->isEmpty()) {
            return null;
        }

        $averageWeight = $weights->avg();

        $ranks = Rank::query()
            ->where('game_id', $gameId)
            ->orderBy('weight')
            ->orderBy('id')
            ->get();

        if ($ranks->isEmpty()) {
            return null;
        }

        $bestRank = null;
        $bestDiff = null;

        foreach ($ranks as $rank) {
            $diff = abs($rank->weight - $averageWeight);
            if ($bestRank === null || $diff < $bestDiff - 1e-9 || (abs($diff - $bestDiff) <= 1e-9 && $rank->weight > $bestRank->weight)) {
                $bestRank = $rank;
                $bestDiff = $diff;
            }
        }

        return $bestRank;
    }

    /**
     * @param  Collection<int, MatchPartyMember>  $acceptedMembers
     */
    private function resolveEffectivePool(MatchParty $party, Collection $acceptedMembers): string
    {
        if ($acceptedMembers->contains(fn (MatchPartyMember $m) => $m->user?->isLowTrust() ?? false)) {
            return MatchQueue::POOL_LOW;
        }

        $allTrusted = $acceptedMembers->isNotEmpty()
            && $acceptedMembers->every(fn (MatchPartyMember $m) => $m->user?->isTrusted() ?? false);

        if ($party->trusted_only && $allTrusted) {
            return MatchQueue::POOL_TRUSTED_ONLY;
        }

        return MatchQueue::POOL_STANDARD;
    }

    /**
     * @param  Collection<int, MatchPartyMember>  $acceptedMembers
     */
    private function computeIsMixedRank(Collection $acceptedMembers): bool
    {
        $rankIds = $acceptedMembers
            ->map(fn (MatchPartyMember $m) => $m->gameAccount?->rank_id)
            ->filter(static fn ($id) => $id !== null)
            ->unique();

        return $rankIds->count() > 1;
    }

    private function maxMembersForGame(?Game $game): int
    {
        $maxLobby = min((int) ($game?->max_party_size ?? 5), max(MatchQueue::LOBBY_SIZES));

        return max(1, min(MatchParty::MAX_PARTY_MEMBERS, $maxLobby - 1));
    }

    private function smallestValidLobbySize(int $memberCount, int $maxGamePartySize): ?int
    {
        foreach (MatchQueue::LOBBY_SIZES as $size) {
            if ($size > $memberCount && $size <= $maxGamePartySize) {
                return $size;
            }
        }

        return null;
    }

    private function isUserAvailableForParty(User $user, ?int $ignorePartyId = null): bool
    {
        if ($this->userHasActiveLobby($user)) {
            return false;
        }

        if ($user->matchQueue()->exists()) {
            return false;
        }

        return ! $user->activePartyMembership()
            ->when($ignorePartyId !== null, fn ($q) => $q->where('party_id', '!=', $ignorePartyId))
            ->exists();
    }

    private function ensureUserAvailableForParty(User $user, ?int $ignorePartyId = null): void
    {
        if ($this->userHasActiveLobby($user)) {
            throw ValidationException::withMessages([
                'user_id' => "{$user->name} is already in an active match lobby.",
            ]);
        }

        if ($user->matchQueue()->exists()) {
            throw ValidationException::withMessages([
                'user_id' => "{$user->name} is currently searching in matchmaking.",
            ]);
        }

        $otherAccepted = $user->activePartyMembership()
            ->when($ignorePartyId !== null, fn ($q) => $q->where('party_id', '!=', $ignorePartyId))
            ->exists();

        if ($otherAccepted) {
            throw ValidationException::withMessages([
                'user_id' => "{$user->name} is already in another matchmaking party.",
            ]);
        }
    }

    private function userHasActiveLobby(User $user): bool
    {
        return $user->conversations()
            ->where('conversations.type', Conversation::TYPE_LOBBY)
            ->notExpired()
            ->exists();
    }
}
