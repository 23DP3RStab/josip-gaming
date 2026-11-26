<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    public function expireOverdueLobbies(): int
    {
        return Conversation::query()
            ->where('type', Conversation::TYPE_LOBBY)
            ->where('status', Conversation::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => Conversation::STATUS_EXPIRED]);
    }

    public function findOrCreatePrivateChat(User $initiator, User $target): Conversation
    {
        $existing = $initiator->conversations()
            ->where('conversations.type', Conversation::TYPE_PRIVATE)
            ->whereHas('users', fn ($query) => $query->where('users.id', $target->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($initiator, $target): Conversation {
            $conversation = Conversation::create([
                'type' => Conversation::TYPE_PRIVATE,
                'status' => Conversation::STATUS_ACTIVE,
            ]);

            $conversation->users()->attach([$initiator->id, $target->id]);

            return $conversation;
        });
    }

    /**
     * Record a vote to stay and promote the lobby to a permanent group chat if unanimous.
     */
    public function voteToStay(Conversation $conversation, User $user): bool
    {
        return DB::transaction(function () use ($conversation, $user): bool {
            Vote::updateOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'user_id' => $user->id,
                    'type' => Vote::TYPE_STAY,
                ],
                []
            );

            $participantCount = $conversation->users()->count();
            $voteCount = $conversation->votes()
                ->where('type', Vote::TYPE_STAY)
                ->count();

            if ($participantCount > 0 && $voteCount >= $participantCount) {
                $conversation->update([
                    'type' => Conversation::TYPE_GROUP,
                    'expires_at' => null,
                ]);

                $conversation->votes()->where('type', Vote::TYPE_STAY)->delete();

                return true;
            }

            return false;
        });
    }

    public function leave(Conversation $conversation, User $user): void
    {
        DB::transaction(function () use ($conversation, $user): void {
            $conversation->users()->detach($user->id);
            $conversation->votes()->where('user_id', $user->id)->delete();

            if ($conversation->users()->count() === 0) {
                $conversation->delete();
            }
        });
    }

    /**
     * Build sidebar conversation payload using a single query.
     *
     * @return array{activeLobby: ?array<string, mixed>, conversations: Collection<int, array<string, mixed>>}
     */
    public function getSidebarConversations(User $user, ?int $currentConversationId = null): array
    {
        $this->expireOverdueLobbies();

        $all = $user->conversations()
            ->notExpired()
            ->with([
                'messages' => fn ($q) => $q->latest()->limit(1),
                'users:id,name',
            ])
            ->get()
            ->map(function (Conversation $conv) use ($user, $currentConversationId): array {
                $lastMsg = $conv->messages->first();
                $me = $conv->users->firstWhere('id', $user->id);
                $lastReadAt = $me?->pivot?->last_read_at;
                $isCurrentPage = $currentConversationId === $conv->id;

                $displayName = $conv->game_name;
                if ($conv->type === Conversation::TYPE_PRIVATE) {
                    $otherUser = $conv->users->firstWhere('id', '!=', $user->id);
                    $displayName = $otherUser?->name ?? 'Private Chat';
                }

                $hasUnread = ! $isCurrentPage
                    && $lastMsg !== null
                    && $lastMsg->user_id !== $user->id
                    && ($lastReadAt === null || Carbon::parse($lastMsg->created_at)->gt(Carbon::parse($lastReadAt)));

                return [
                    'id' => $conv->id,
                    'type' => $conv->type,
                    'status' => $conv->status,
                    'game_name' => $displayName,
                    'expires_at' => $conv->expires_at?->toIso8601String(),
                    'latest_message_at' => ($lastMsg?->created_at ?? $conv->created_at)?->toIso8601String(),
                    'has_unread' => $hasUnread,
                ];
            })
            ->sortByDesc('latest_message_at')
            ->values();

        $activeLobby = $all->firstWhere('type', Conversation::TYPE_LOBBY);

        return [
            'activeLobby' => $activeLobby,
            'conversations' => $all,
        ];
    }
}
