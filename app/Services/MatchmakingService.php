<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\GameAccount;
use App\Models\MatchQueue;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Support\Facades\DB;

class MatchmakingService
{
    public function __construct(
        private readonly ConversationService $conversationService
    ) {}

    /**
     * Add user to matchmaking queue and create a lobby if enough players match.
     *
     * @param  array{game_account_id: int, mood: string, mic_required: bool, language: string, lobby_size: int}  $validated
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

        /** @var GameAccount $account */
        $account = $user->gameAccounts()
            ->with('game')
            ->findOrFail($validated['game_account_id']);

        return DB::transaction(function () use ($user, $account, $validated): ?Conversation {
            $reputationPool = $this->resolvePoolForUser($user, (bool) ($validated['trusted_only'] ?? false));

            MatchQueue::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'game_account_id' => $account->id,
                    'game_id' => $account->game_id,
                    'rank_id' => $account->rank_id,
                    'mood' => $validated['mood'],
                    'mic_required' => (bool) $validated['mic_required'],
                    'language' => $validated['language'],
                    'lobby_size' => (int) $validated['lobby_size'],
                    'reputation_pool' => $reputationPool,
                ]
            );

            $lobbySize = (int) $validated['lobby_size'];

            $potentialMatches = MatchQueue::query()
                ->where('game_id', $account->game_id)
                ->where('rank_id', $account->rank_id)
                ->where('mood', $validated['mood'])
                ->where('language', $validated['language'])
                ->where('lobby_size', $lobbySize)
                ->where('mic_required', (bool) $validated['mic_required'])
                ->when(
                    $reputationPool === MatchQueue::POOL_LOW,
                    fn ($q) => $q->where('reputation_pool', MatchQueue::POOL_LOW),
                    fn ($q) => $q->where('reputation_pool', '!=', MatchQueue::POOL_LOW)
                )
                ->with('user:id,reputation_score')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->get();

            if ($potentialMatches->count() < $lobbySize) {
                return null;
            }

            /** @var array<int, array{pool: string, score: int}> $candidateMeta */
            $candidateMeta = [];
            $orderedCandidateIds = [];
            foreach ($potentialMatches as $entry) {
                $uid = (int) $entry->user_id;
                $orderedCandidateIds[] = $uid;
                $candidateMeta[$uid] = [
                    'pool' => (string) ($entry->reputation_pool ?: MatchQueue::POOL_STANDARD),
                    'score' => (int) ($entry->user?->reputation_score ?? User::REPUTATION_DEFAULT),
                ];
            }

            $matchedUserIds = $this->findCompatibleGroup($user->id, $orderedCandidateIds, $lobbySize, $candidateMeta);

            if ($matchedUserIds === null) {
                return null;
            }

            $conversation = Conversation::create([
                'type' => Conversation::TYPE_LOBBY,
                'game_name' => $account->game->name,
                'status' => Conversation::STATUS_ACTIVE,
                'expires_at' => now()->addHours(Conversation::LOBBY_DURATION_HOURS),
            ]);

            $conversation->users()->attach($matchedUserIds);

            MatchQueue::whereIn('user_id', $matchedUserIds)->delete();

            return $conversation;
        });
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
     * Find a conflict-free squad of size $lobbySize containing $anchorUserId where
     * no two players have blocked one another and all reputation pool constraints hold.
     *
     * @param  list<int>  $orderedCandidateIds
     * @param  array<int, array{pool: string, score: int}>  $candidateMeta
     * @return ?list<int>
     */
    private function findCompatibleGroup(
        int $anchorUserId,
        array $orderedCandidateIds,
        int $lobbySize,
        array $candidateMeta
    ): ?array {
        if (count($orderedCandidateIds) < $lobbySize) {
            return null;
        }

        $blocks = UserBlock::query()
            ->whereIn('blocker_id', $orderedCandidateIds)
            ->whereIn('blocked_id', $orderedCandidateIds)
            ->get(['blocker_id', 'blocked_id']);

        /** @var array<int, array<int, bool>> $incompatibleMap */
        $incompatibleMap = [];
        foreach ($blocks as $block) {
            $incompatibleMap[(int) $block->blocker_id][(int) $block->blocked_id] = true;
            $incompatibleMap[(int) $block->blocked_id][(int) $block->blocker_id] = true;
        }

        // Enforce pairwise reputation pool compatibility:
        // - Low Trust pool only matches with Low Trust pool
        // - Any player queued as trusted_only requires every squadmate to have reputation >= 75
        $count = count($orderedCandidateIds);
        for ($i = 0; $i < $count; $i++) {
            $a = $orderedCandidateIds[$i];
            $metaA = $candidateMeta[$a];

            for ($j = $i + 1; $j < $count; $j++) {
                $b = $orderedCandidateIds[$j];
                $metaB = $candidateMeta[$b];

                if (! $this->arePoolsCompatible($metaA, $metaB)) {
                    $incompatibleMap[$a][$b] = true;
                    $incompatibleMap[$b][$a] = true;
                }
            }
        }

        $others = array_values(array_filter(
            $orderedCandidateIds,
            static fn (int $id): bool => $id !== $anchorUserId && empty($incompatibleMap[$anchorUserId][$id])
        ));

        if (count($others) < $lobbySize - 1) {
            return null;
        }

        $selected = [$anchorUserId];

        if ($this->searchCompatibleSquad($selected, $others, 0, $lobbySize, $incompatibleMap)) {
            return $selected;
        }

        return null;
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
     * @param  list<int>  $selected
     * @param  list<int>  $candidates
     * @param  array<int, array<int, bool>>  $blockedMap
     */
    private function searchCompatibleSquad(
        array &$selected,
        array $candidates,
        int $startIndex,
        int $targetSize,
        array $blockedMap
    ): bool {
        if (count($selected) === $targetSize) {
            return true;
        }

        $needed = $targetSize - count($selected);
        $total = count($candidates);

        for ($i = $startIndex; $i <= $total - $needed; $i++) {
            $candidateId = $candidates[$i];
            $compatible = true;

            foreach ($selected as $memberId) {
                if (! empty($blockedMap[$memberId][$candidateId])) {
                    $compatible = false;
                    break;
                }
            }

            if (! $compatible) {
                continue;
            }

            $selected[] = $candidateId;

            if ($this->searchCompatibleSquad($selected, $candidates, $i + 1, $targetSize, $blockedMap)) {
                return true;
            }

            array_pop($selected);
        }

        return false;
    }

    public function leaveQueue(User $user): void
    {
        MatchQueue::where('user_id', $user->id)->delete();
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
