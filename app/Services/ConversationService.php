<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Report;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ConversationService
{
    public const SIDEBAR_ADMIN_REPORT_LIMIT = 10;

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
        if ($conversation->type === Conversation::TYPE_REPORT) {
            $report = $conversation->report;
            if ($report && $report->reporter_id === $user->id && $conversation->isClosed()) {
                $report->update(['reporter_dismissed_at' => now()]);
            }

            return;
        }

        DB::transaction(function () use ($conversation, $user): void {
            $conversation->users()->detach($user->id);
            $conversation->votes()->where('user_id', $user->id)->delete();

            if ($conversation->users()->count() === 0) {
                $conversation->delete();
            }
        });
    }

    /**
     * Build sidebar conversation payload using minimal queries, keeping report chats separate.
     *
     * @return array{
     *     activeLobby: ?array<string, mixed>,
     *     conversations: Collection<int, array<string, mixed>>,
     *     reportChats: Collection<int, array<string, mixed>>,
     *     reportChatsTotal: int
     * }
     */
    public function getSidebarConversations(User $user, ?int $currentConversationId = null): array
    {
        $this->expireOverdueLobbies();

        $all = $user->conversations()
            ->where('conversations.type', '!=', Conversation::TYPE_REPORT)
            ->notExpired()
            ->with([
                'messages' => fn ($q) => $q->latest('id')->limit(1),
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
        $reportData = $this->getSidebarReportChats($user, $currentConversationId);

        return [
            'activeLobby' => $activeLobby,
            'conversations' => $all,
            'reportChats' => $reportData['items'],
            'reportChatsTotal' => $reportData['total'],
        ];
    }

    /**
     * @return array{items: Collection<int, array<string, mixed>>, total: int}
     */
    private function getSidebarReportChats(User $user, ?int $currentConversationId = null): array
    {
        $query = Report::query()
            ->whereNotNull('report_conversation_id')
            ->with([
                'reporter:id,name',
                'reported:id,name',
                'reportConversation.messages' => fn ($q) => $q->latest('id')->limit(1),
                'reportConversation.users:id,name',
            ]);

        if ($user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('status', Report::STATUS_PENDING)
                    ->orWhere(function ($own) use ($user) {
                        $own->where('reporter_id', $user->id)
                            ->whereNull('reporter_dismissed_at');
                    });
            });
        } else {
            $query->where('reporter_id', $user->id)
                ->whereNull('reporter_dismissed_at');
        }

        $sorted = $query->get()
            ->filter(fn (Report $report) => $report->reportConversation !== null)
            ->unique('report_conversation_id')
            ->map(function (Report $report) use ($user, $currentConversationId): array {
                $conv = $report->reportConversation;
                $lastMsg = $conv->messages->first();
                $me = $conv->users->firstWhere('id', $user->id);
                $lastReadAt = $me?->pivot?->last_read_at;
                $isCurrentPage = $currentConversationId === $conv->id;

                $hasUnread = ! $isCurrentPage
                    && $lastMsg !== null
                    && ($lastMsg->user_id !== $user->id || ($lastMsg->is_system && $report->status === Report::STATUS_RESOLVED && $report->reporter_id === $user->id))
                    && ($lastReadAt === null || Carbon::parse($lastMsg->created_at)->gt(Carbon::parse($lastReadAt)));

                return [
                    'id' => $conv->id,
                    'report_id' => $report->id,
                    'type' => Conversation::TYPE_REPORT,
                    'status' => $conv->status,
                    'report_status' => $report->status,
                    'resolution_action' => $report->resolution_action,
                    'game_name' => $conv->game_name ?: "Report #{$report->id}",
                    'reported_name' => $report->reported?->name,
                    'reporter_name' => $report->reporter?->name,
                    'latest_message_at' => ($lastMsg?->created_at ?? $conv->created_at)?->toIso8601String(),
                    'has_unread' => $hasUnread,
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => ($a['report_status'] === Report::STATUS_PENDING ? 0 : 1) <=> ($b['report_status'] === Report::STATUS_PENDING ? 0 : 1),
                fn (array $a, array $b) => strcmp((string) $b['latest_message_at'], (string) $a['latest_message_at']),
            ])
            ->values();

        $total = $sorted->count();

        if ($user->isAdmin() && $total > self::SIDEBAR_ADMIN_REPORT_LIMIT) {
            $items = $sorted->take(self::SIDEBAR_ADMIN_REPORT_LIMIT)->values();

            if ($currentConversationId !== null && ! $items->contains('id', $currentConversationId)) {
                $activeItem = $sorted->firstWhere('id', $currentConversationId);
                if ($activeItem !== null) {
                    $items->pop();
                    $items->push($activeItem);
                }
            }

            return [
                'items' => $items->values(),
                'total' => $total,
            ];
        }

        return [
            'items' => $sorted,
            'total' => $total,
        ];
    }
}
