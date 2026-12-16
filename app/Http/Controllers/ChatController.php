<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\UpdateConversationRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\UserFeedback;
use App\Services\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function __construct(
        private readonly ConversationService $conversationService
    ) {}

    public function show(Request $request, Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        $this->conversationService->expireOverdueLobbies();
        $conversation->refresh();

        if ($conversation->type === Conversation::TYPE_LOBBY && ! $conversation->expires_at) {
            $conversation->update([
                'expires_at' => now()->addHours(Conversation::LOBBY_DURATION_HOURS),
            ]);
        }

        if ($conversation->type === Conversation::TYPE_REPORT && $request->user()->isAdmin()) {
            $conversation->users()->syncWithoutDetaching([
                $request->user()->id => ['last_read_at' => now()],
            ]);
        }

        return Inertia::render('Chat/Show', [
            'conversation' => $this->serializeConversation($conversation, $request->user()),
            'messages' => $conversation->messages()
                ->with('user:id,name,role')
                ->orderBy('id')
                ->get()
                ->map(fn (Message $msg) => $this->serializeMessage($msg))
                ->values(),
            'votes' => $conversation->votes()->get(['id', 'user_id', 'type']),
        ]);
    }

    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        if ($conversation->type === Conversation::TYPE_LOBBY) {
            $this->conversationService->expireOverdueLobbies();
            $conversation->refresh();
        }

        $afterId = max(0, $request->integer('after_id', 0));

        $newMessages = $conversation->messages()
            ->where('id', '>', $afterId)
            ->with('user:id,name,role')
            ->orderBy('id')
            ->get()
            ->map(fn (Message $msg) => $this->serializeMessage($msg))
            ->values();

        return response()->json([
            'messages' => $newMessages,
            'votes' => $conversation->type === Conversation::TYPE_LOBBY
                ? $conversation->votes()->get(['id', 'user_id', 'type'])
                : [],
            'conversation' => $this->serializeConversation($conversation, $request->user()),
        ]);
    }

    public function startPrivateChat(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot start a private chat with yourself.');

        if ($request->user()->hasBlockBetween($user)) {
            return back()->with('error', 'You cannot message this player while a block is active.');
        }

        $conversation = $this->conversationService->findOrCreatePrivateChat($request->user(), $user);

        return redirect()->route('chat.show', $conversation);
    }

    public function storeMessage(StoreMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        if ($conversation->type === Conversation::TYPE_REPORT && $user->isAdmin()) {
            $conversation->users()->syncWithoutDetaching([
                $user->id => ['last_read_at' => now()],
            ]);
        }

        $conversation->messages()->create([
            'user_id' => $user->id,
            'message_text' => $request->validated()['message_text'],
            'is_system' => false,
        ]);

        $conversation->users()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);

        return back();
    }

    public function update(UpdateConversationRequest $request, Conversation $conversation): RedirectResponse
    {
        $conversation->update([
            'game_name' => $request->validated()['name'],
        ]);

        return back();
    }

    public function leave(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('leave', $conversation);

        $this->conversationService->leave($conversation, $request->user());

        return redirect()->route('dashboard');
    }

    public function voteToStay(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('vote', $conversation);

        $this->conversationService->voteToStay($conversation, $request->user());

        return back();
    }

    public function markAsRead(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('markAsRead', $conversation);

        $userId = $request->user()->id;

        if ($conversation->type === Conversation::TYPE_REPORT) {
            $conversation->users()->syncWithoutDetaching([
                $userId => ['last_read_at' => now()],
            ]);
        }

        $conversation->users()->updateExistingPivot($userId, [
            'last_read_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeConversation(Conversation $conversation, User $viewer): array
    {
        $users = $conversation->users()->get([
            'users.id',
            'users.name',
            'users.role',
            'users.status',
            'users.last_seen_at',
            'users.reputation_score',
        ]);
        $myBlockedIds = $viewer->blocks()->pluck('blocked_id')->all();
        $displayName = $conversation->game_name;
        $isBlockedPrivate = false;
        $blockedByMe = false;
        $otherPrivateUserId = null;

        if ($conversation->type === Conversation::TYPE_PRIVATE) {
            $otherUser = $users->firstWhere('id', '!=', $viewer->id);
            $displayName = $otherUser?->name ?? 'Private Chat';
            if ($otherUser) {
                $otherPrivateUserId = $otherUser->id;
                $blockedByMe = in_array($otherUser->id, $myBlockedIds, true);
                $isBlockedPrivate = $blockedByMe || $viewer->isBlockedBy($otherUser);
            }
        }

        $reportData = null;
        if ($conversation->type === Conversation::TYPE_REPORT) {
            $report = $conversation->report()->with(['reporter:id,name', 'reported:id,name'])->first();
            if ($report) {
                $reportData = [
                    'id' => $report->id,
                    'status' => $report->status,
                    'resolution_action' => $report->resolution_action,
                    'reason' => $report->reason,
                    'reporter_id' => $report->reporter_id,
                    'reporter_name' => $report->reporter?->name,
                    'reported_name' => $report->reported?->name,
                    'can_dismiss' => $conversation->isClosed() && $report->reporter_id === $viewer->id,
                ];
            }
        }

        $isFeedbackEligible = in_array($conversation->type, [Conversation::TYPE_LOBBY, Conversation::TYPE_GROUP], true);
        $myConvFeedback = collect();
        $recentCooldownByRecipient = collect();

        if ($isFeedbackEligible) {
            $otherIds = $users->pluck('id')->reject(fn (int $id) => $id === $viewer->id)->values()->all();

            if (count($otherIds) > 0) {
                $myConvFeedback = UserFeedback::query()
                    ->where('giver_id', $viewer->id)
                    ->where('conversation_id', $conversation->id)
                    ->whereIn('recipient_id', $otherIds)
                    ->get()
                    ->keyBy('recipient_id');

                $recentCooldownByRecipient = UserFeedback::query()
                    ->where('giver_id', $viewer->id)
                    ->whereIn('recipient_id', $otherIds)
                    ->where('created_at', '>=', now()->subDays(UserFeedback::COOLDOWN_DAYS))
                    ->where(function ($q) use ($conversation) {
                        $q->whereNull('conversation_id')
                            ->orWhere('conversation_id', '!=', $conversation->id);
                    })
                    ->latest('created_at')
                    ->get()
                    ->unique('recipient_id')
                    ->keyBy('recipient_id');
            }
        }

        $viewerRow = $users->firstWhere('id', $viewer->id);

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'status' => $conversation->status,
            'game_name' => $displayName,
            'created_at' => $conversation->created_at?->toIso8601String(),
            'expires_at' => $conversation->expires_at?->toIso8601String(),
            'feedback_prompt_dismissed' => $viewerRow?->pivot?->feedback_prompt_dismissed_at !== null,
            'feedback_leave_min_minutes' => UserFeedback::PROMPT_LEAVE_MIN_MINUTES,
            'is_expired' => $conversation->isExpired(),
            'is_closed' => $conversation->isClosed(),
            'is_locked' => $conversation->isLocked(),
            'is_blocked_private' => $isBlockedPrivate,
            'blocked_by_me' => $blockedByMe,
            'other_user_id' => $otherPrivateUserId,
            'report' => $reportData,
            'users' => $users->map(function (User $u) use ($myBlockedIds, $myConvFeedback, $recentCooldownByRecipient): array {
                /** @var ?UserFeedback $existingFb */
                $existingFb = $myConvFeedback->get($u->id);
                /** @var ?UserFeedback $cooldownFb */
                $cooldownFb = $existingFb ? null : $recentCooldownByRecipient->get($u->id);

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->role,
                    'status' => $u->effectiveStatus(),
                    'reputation_score' => (int) ($u->reputation_score ?? User::REPUTATION_DEFAULT),
                    'reputation_tier' => $u->reputationTier(),
                    'is_blocked' => in_array($u->id, $myBlockedIds, true),
                    'my_feedback' => $existingFb ? [
                        'rating' => $existingFb->rating,
                        'tags' => $existingFb->tags ?? [],
                        'comment' => $existingFb->comment ?? '',
                    ] : null,
                    'feedback_cooldown_until' => $cooldownFb?->created_at?->copy()->addDays(UserFeedback::COOLDOWN_DAYS)->toIso8601String(),
                ];
            })->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(Message $msg): array
    {
        return [
            'id' => $msg->id,
            'user_id' => $msg->user_id,
            'message_text' => $msg->message_text,
            'is_system' => (bool) $msg->is_system,
            'created_at' => $msg->created_at?->toIso8601String(),
            'user' => $msg->user ? [
                'id' => $msg->user->id,
                'name' => $msg->user->name,
                'role' => $msg->user->role,
            ] : null,
        ];
    }
}
