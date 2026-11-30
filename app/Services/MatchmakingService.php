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
                ->orderBy('created_at')
                ->lockForUpdate()
                ->get();

            if ($potentialMatches->count() < $lobbySize) {
                return null;
            }

            $orderedCandidateIds = $potentialMatches->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            $matchedUserIds = $this->findCompatibleGroup($user->id, $orderedCandidateIds, $lobbySize);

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

    /**
     * Find a conflict-free squad of size $lobbySize containing $anchorUserId where
     * no two players have blocked one another.
     *
     * @param  list<int>  $orderedCandidateIds
     * @return ?list<int>
     */
    private function findCompatibleGroup(int $anchorUserId, array $orderedCandidateIds, int $lobbySize): ?array
    {
        if (count($orderedCandidateIds) < $lobbySize) {
            return null;
        }

        $blocks = UserBlock::query()
            ->whereIn('blocker_id', $orderedCandidateIds)
            ->whereIn('blocked_id', $orderedCandidateIds)
            ->get(['blocker_id', 'blocked_id']);

        /** @var array<int, array<int, bool>> $blockedMap */
        $blockedMap = [];
        foreach ($blocks as $block) {
            $blockedMap[(int) $block->blocker_id][(int) $block->blocked_id] = true;
            $blockedMap[(int) $block->blocked_id][(int) $block->blocker_id] = true;
        }

        $others = array_values(array_filter(
            $orderedCandidateIds,
            static fn (int $id): bool => $id !== $anchorUserId && empty($blockedMap[$anchorUserId][$id])
        ));

        if (count($others) < $lobbySize - 1) {
            return null;
        }

        $selected = [$anchorUserId];

        if ($this->searchCompatibleSquad($selected, $others, 0, $lobbySize, $blockedMap)) {
            return $selected;
        }

        return null;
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
