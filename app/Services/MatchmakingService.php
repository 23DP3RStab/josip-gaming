<?php

namespace App\Services;

use App\Models\Conversation;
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

class MatchmakingService
{
    public function __construct(
        private readonly ConversationService $conversationService
    ) {}

    /**
     * Add a solo user to matchmaking queue and create a lobby if compatible units match.
     *
     * @param  array{
     *     game_account_id: int,
     *     mood: string,
     *     mic_required: bool,
     *     language: string,
     *     lobby_size: int,
     *     trusted_only?: bool,
     *     strict_rank?: bool
     * }  $validated
     */
    public function joinQueue(User $user, array $validated): ?Conversation
    {
        $this->conversationService->expireOverdueLobbies();

        $existingLobby = $user->conversations()
            ->where('conversations.type', Conversation::TYPE_LOBBY)
            ->notExpired()
            ->first();

        if ($existingLobby) {
            return $existingLobby;
        }

        if ($user->activePartyMembership()->exists()) {
            throw ValidationException::withMessages([
                'party' => 'Leave your current party before queueing solo.',
            ]);
        }

        /** @var GameAccount $account */
        $account = $user->gameAccounts()
            ->with('game')
            ->findOrFail($validated['game_account_id']);

        return DB::transaction(function () use ($user, $account, $validated): ?Conversation {
            $reputationPool = $this->resolvePoolForUser($user, (bool) ($validated['trusted_only'] ?? false));
            $lobbySize = (int) $validated['lobby_size'];
            $strictRank = (bool) ($validated['strict_rank'] ?? false);

            MatchQueue::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'party_id' => null,
                    'game_account_id' => $account->id,
                    'game_id' => $account->game_id,
                    'rank_id' => $account->rank_id,
                    'mood' => $validated['mood'],
                    'mic_required' => (bool) $validated['mic_required'],
                    'language' => $validated['language'],
                    'lobby_size' => $lobbySize,
                    'reputation_pool' => $reputationPool,
                    'strict_rank' => $strictRank,
                ]
            );

            return $this->attemptMatchForUnit(
                "solo_{$user->id}",
                $account->game_id,
                $account->rank_id,
                $validated['mood'],
                $validated['language'],
                $lobbySize,
                (bool) $validated['mic_required'],
                $reputationPool,
                $account->game->name
            );
        });
    }

    /**
     * Queue all accepted members of a pre-made party as a single matchmaking unit.
     * Must be invoked inside a DB transaction after validating party readiness.
     *
     * @param  Collection<int, MatchPartyMember>  $acceptedMembers
     */
    public function joinPartyQueue(
        MatchParty $party,
        Collection $acceptedMembers,
        Rank $effectiveRank,
        string $effectivePool,
        bool $effectiveStrictRank
    ): ?Conversation {
        $now = now();

        foreach ($acceptedMembers as $member) {
            MatchQueue::updateOrCreate(
                ['user_id' => $member->user_id],
                [
                    'party_id' => $party->id,
                    'game_account_id' => $member->game_account_id,
                    'game_id' => $party->game_id,
                    'rank_id' => $effectiveRank->id,
                    'mood' => $party->mood,
                    'mic_required' => (bool) $party->mic_required,
                    'language' => $party->language,
                    'lobby_size' => (int) $party->lobby_size,
                    'reputation_pool' => $effectivePool,
                    'strict_rank' => $effectiveStrictRank,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $party->update(['status' => MatchParty::STATUS_SEARCHING]);

        /** @var Game $game */
        $game = $party->relationLoaded('game') ? $party->game : Game::findOrFail($party->game_id);

        return $this->attemptMatchForUnit(
            "party_{$party->id}",
            $party->game_id,
            $effectiveRank->id,
            $party->mood,
            $party->language,
            (int) $party->lobby_size,
            (bool) $party->mic_required,
            $effectivePool,
            $game->name
        );
    }

    /**
     * Match compatible queue units (solo players of size 1 and pre-made parties of size k)
     * anchored on $anchorUnitKey so total player count equals $lobbySize, with zero
     * mutual blocks, satisfied reputation pool rules, and satisfied strict_rank preferences.
     */
    private function attemptMatchForUnit(
        string $anchorUnitKey,
        int $gameId,
        int $bucketRankId,
        string $mood,
        string $language,
        int $lobbySize,
        bool $micRequired,
        string $reputationPool,
        string $gameName
    ): ?Conversation {
        $potentialMatches = MatchQueue::query()
            ->where('game_id', $gameId)
            ->where('rank_id', $bucketRankId)
            ->where('mood', $mood)
            ->where('language', $language)
            ->where('lobby_size', $lobbySize)
            ->where('mic_required', $micRequired)
            ->when(
                $reputationPool === MatchQueue::POOL_LOW,
                fn ($q) => $q->where('reputation_pool', MatchQueue::POOL_LOW),
                fn ($q) => $q->where('reputation_pool', '!=', MatchQueue::POOL_LOW)
            )
            ->with([
                'user:id,reputation_score',
                'gameAccount:id,rank_id',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($potentialMatches->count() < $lobbySize) {
            return null;
        }

        /**
         * @var array<string, array{
         *     key: string,
         *     party_id: ?int,
         *     user_ids: list<int>,
         *     size: int,
         *     strict_rank: bool,
         *     is_mixed_rank: bool,
         *     members: list<array{id: int, pool: string, score: int}>
         * }> $unitsByKey
         */
        $unitsByKey = [];
        $allUserIds = [];

        foreach ($potentialMatches as $entry) {
            $uid = (int) $entry->user_id;
            $partyId = $entry->party_id ? (int) $entry->party_id : null;
            $unitKey = $partyId !== null ? "party_{$partyId}" : "solo_{$uid}";
            $actualRankId = (int) ($entry->gameAccount?->rank_id ?? $bucketRankId);

            if (! isset($unitsByKey[$unitKey])) {
                $unitsByKey[$unitKey] = [
                    'key' => $unitKey,
                    'party_id' => $partyId,
                    'user_ids' => [],
                    'size' => 0,
                    'strict_rank' => false,
                    'is_mixed_rank' => false,
                    'members' => [],
                ];
            }

            $unitsByKey[$unitKey]['user_ids'][] = $uid;
            $unitsByKey[$unitKey]['size']++;
            if ((bool) $entry->strict_rank) {
                $unitsByKey[$unitKey]['strict_rank'] = true;
            }
            if ($actualRankId !== $bucketRankId) {
                $unitsByKey[$unitKey]['is_mixed_rank'] = true;
            }
            $unitsByKey[$unitKey]['members'][] = [
                'id' => $uid,
                'pool' => (string) ($entry->reputation_pool ?: MatchQueue::POOL_STANDARD),
                'score' => (int) ($entry->user?->reputation_score ?? User::REPUTATION_DEFAULT),
            ];
            $allUserIds[] = $uid;
        }

        if (! isset($unitsByKey[$anchorUnitKey])) {
            return null;
        }

        $anchorUnit = $unitsByKey[$anchorUnitKey];
        if ($anchorUnit['size'] > $lobbySize) {
            return null;
        }

        $matchedUnits = $this->findCompatibleUnits(
            $anchorUnit,
            array_values($unitsByKey),
            $lobbySize,
            $allUserIds
        );

        if ($matchedUnits === null) {
            return null;
        }

        $matchedUserIds = [];
        $matchedPartyIds = [];

        foreach ($matchedUnits as $unit) {
            foreach ($unit['user_ids'] as $uid) {
                $matchedUserIds[] = $uid;
            }
            if ($unit['party_id'] !== null) {
                $matchedPartyIds[] = $unit['party_id'];
            }
        }

        $conversation = Conversation::create([
            'type' => Conversation::TYPE_LOBBY,
            'game_name' => $gameName,
            'status' => Conversation::STATUS_ACTIVE,
            'expires_at' => now()->addHours(Conversation::LOBBY_DURATION_HOURS),
        ]);

        $conversation->users()->attach($matchedUserIds);

        MatchQueue::whereIn('user_id', $matchedUserIds)->delete();

        if (count($matchedPartyIds) > 0) {
            MatchParty::whereIn('id', $matchedPartyIds)->delete();
        }

        return $conversation;
    }

    private function resolvePoolForUser(User $user, bool $trustedOnlyRequested): string
    {
        if ($user->isLowTrust()) {
            return MatchQueue::POOL_LOW;
        }

        if ($trustedOnlyRequested && $user->isTrusted()) {
            return MatchQueue::POOL_TRUSTED_ONLY;
        }

        return MatchQueue::POOL_STANDARD;
    }

    /**
     * Find a conflict-free subset of queue units anchored on $anchorUnit whose combined
     * player count equals $lobbySize, enforcing blocks, reputation pools, and strict_rank.
     *
     * @param  array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}  $anchorUnit
     * @param  list<array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}>  $orderedUnits
     * @param  list<int>  $allUserIds
     * @return ?list<array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}>
     */
    private function findCompatibleUnits(
        array $anchorUnit,
        array $orderedUnits,
        int $lobbySize,
        array $allUserIds
    ): ?array {
        $blocks = UserBlock::query()
            ->whereIn('blocker_id', $allUserIds)
            ->whereIn('blocked_id', $allUserIds)
            ->get(['blocker_id', 'blocked_id']);

        /** @var array<int, array<int, bool>> $blockedUsers */
        $blockedUsers = [];
        foreach ($blocks as $block) {
            $blockedUsers[(int) $block->blocker_id][(int) $block->blocked_id] = true;
            $blockedUsers[(int) $block->blocked_id][(int) $block->blocker_id] = true;
        }

        /** @var array<string, array<string, bool>> $incompatibleUnits */
        $incompatibleUnits = [];
        $unitCount = count($orderedUnits);

        for ($i = 0; $i < $unitCount; $i++) {
            $unitA = $orderedUnits[$i];
            for ($j = $i + 1; $j < $unitCount; $j++) {
                $unitB = $orderedUnits[$j];

                if (! $this->areUnitsCompatible($unitA, $unitB, $blockedUsers)) {
                    $incompatibleUnits[$unitA['key']][$unitB['key']] = true;
                    $incompatibleUnits[$unitB['key']][$unitA['key']] = true;
                }
            }
        }

        $remainingNeeded = $lobbySize - $anchorUnit['size'];
        $others = array_values(array_filter(
            $orderedUnits,
            static fn (array $unit): bool => $unit['key'] !== $anchorUnit['key']
                && $unit['size'] <= $remainingNeeded
                && empty($incompatibleUnits[$anchorUnit['key']][$unit['key']])
        ));

        $availableSeats = array_sum(array_column($others, 'size'));
        if ($availableSeats < $remainingNeeded) {
            return null;
        }

        $selected = [$anchorUnit];

        if ($this->searchCompatibleUnitSquad($selected, $anchorUnit['size'], $others, 0, $lobbySize, $incompatibleUnits)) {
            return $selected;
        }

        return null;
    }

    /**
     * @param  array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}  $unitA
     * @param  array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}  $unitB
     * @param  array<int, array<int, bool>>  $blockedUsers
     */
    private function areUnitsCompatible(array $unitA, array $unitB, array $blockedUsers): bool
    {
        if ($unitA['strict_rank'] && $unitB['is_mixed_rank']) {
            return false;
        }

        if ($unitB['strict_rank'] && $unitA['is_mixed_rank']) {
            return false;
        }

        foreach ($unitA['members'] as $memberA) {
            foreach ($unitB['members'] as $memberB) {
                if (! empty($blockedUsers[$memberA['id']][$memberB['id']])) {
                    return false;
                }

                if (! $this->arePoolsCompatible($memberA, $memberB)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array{pool: string, score: int}  $a
     * @param  array{pool: string, score: int}  $b
     */
    private function arePoolsCompatible(array $a, array $b): bool
    {
        $aLow = $a['pool'] === MatchQueue::POOL_LOW || $a['score'] <= User::TIER_LOW_TRUST_MAX;
        $bLow = $b['pool'] === MatchQueue::POOL_LOW || $b['score'] <= User::TIER_LOW_TRUST_MAX;

        if ($aLow || $bLow) {
            return $aLow && $bLow;
        }

        if ($a['pool'] === MatchQueue::POOL_TRUSTED_ONLY && $b['score'] <= User::TIER_GOOD_MAX) {
            return false;
        }

        if ($b['pool'] === MatchQueue::POOL_TRUSTED_ONLY && $a['score'] <= User::TIER_GOOD_MAX) {
            return false;
        }

        return true;
    }

    /**
     * @param  list<array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}>  $selected
     * @param  list<array{key: string, party_id: ?int, user_ids: list<int>, size: int, strict_rank: bool, is_mixed_rank: bool, members: list<array{id: int, pool: string, score: int}>}>  $candidates
     * @param  array<string, array<string, bool>>  $incompatibleUnits
     */
    private function searchCompatibleUnitSquad(
        array &$selected,
        int $currentSize,
        array $candidates,
        int $startIndex,
        int $targetSize,
        array $incompatibleUnits
    ): bool {
        if ($currentSize === $targetSize) {
            return true;
        }

        $total = count($candidates);
        $needed = $targetSize - $currentSize;

        for ($i = $startIndex; $i < $total; $i++) {
            $candidate = $candidates[$i];

            if ($candidate['size'] > $needed) {
                continue;
            }

            $compatible = true;
            foreach ($selected as $picked) {
                if (! empty($incompatibleUnits[$picked['key']][$candidate['key']])) {
                    $compatible = false;
                    break;
                }
            }

            if (! $compatible) {
                continue;
            }

            $selected[] = $candidate;

            if ($this->searchCompatibleUnitSquad($selected, $currentSize + $candidate['size'], $candidates, $i + 1, $targetSize, $incompatibleUnits)) {
                return true;
            }

            array_pop($selected);
        }

        return false;
    }

    public function leaveQueue(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $entry = MatchQueue::where('user_id', $user->id)->lockForUpdate()->first();

            if ($entry && $entry->party_id !== null) {
                $partyId = (int) $entry->party_id;
                MatchQueue::where('party_id', $partyId)->delete();
                MatchParty::where('id', $partyId)->update(['status' => MatchParty::STATUS_FORMING]);

                return;
            }

            if ($entry) {
                $entry->delete();
            }

            // Also ensure any searching party the user belongs to returns to forming
            $membership = $user->activePartyMembership()->with('party')->first();
            if ($membership?->party && $membership->party->isSearching()) {
                MatchQueue::where('party_id', $membership->party->id)->delete();
                $membership->party->update(['status' => MatchParty::STATUS_FORMING]);
            }
        });
    }

    /**
     * @return array{matched: bool, in_queue: bool, queued_at: ?string, lobby_id: ?int, game_name: ?string}
     */
    public function getStatus(User $user): array
    {
        $this->conversationService->expireOverdueLobbies();

        $lobby = $user->conversations()
            ->where('conversations.type', Conversation::TYPE_LOBBY)
            ->notExpired()
            ->first();

        $queueEntry = $lobby ? null : $user->matchQueue()->first();

        return [
            'matched' => $lobby !== null,
            'in_queue' => $queueEntry !== null,
            'queued_at' => $queueEntry?->created_at?->toIso8601String(),
            'lobby_id' => $lobby?->id,
            'game_name' => $lobby?->game_name,
        ];
    }
}
