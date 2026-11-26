<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Http\Requests\UpdateConversationRequest;
use App\Models\Conversation;
use App\Models\User;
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

        $users = $conversation->users()->get(['users.id', 'users.name']);
        $displayName = $conversation->game_name;

        if ($conversation->type === Conversation::TYPE_PRIVATE) {
            $otherUser = $users->firstWhere('id', '!=', $request->user()->id);
            $displayName = $otherUser?->name ?? 'Private Chat';
        }

        return Inertia::render('Chat/Show', [
            'conversation' => [
                'id' => $conversation->id,
                'type' => $conversation->type,
                'status' => $conversation->status,
                'game_name' => $displayName,
                'expires_at' => $conversation->expires_at?->toIso8601String(),
                'is_expired' => $conversation->isExpired(),
                'users' => $users->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->values(),
            ],
            'messages' => $conversation->messages()
                ->with('user:id,name')
                ->orderBy('created_at')
                ->get()
                ->map(fn ($msg) => [
                    'id' => $msg->id,
                    'user_id' => $msg->user_id,
                    'message_text' => $msg->message_text,
                    'created_at' => $msg->created_at?->toIso8601String(),
                    'user' => $msg->user ? ['id' => $msg->user->id, 'name' => $msg->user->name] : null,
                ]),
            'votes' => $conversation->votes()->get(['id', 'user_id', 'type']),
        ]);
    }

    public function startPrivateChat(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot start a private chat with yourself.');

        $conversation = $this->conversationService->findOrCreatePrivateChat($request->user(), $user);

        return redirect()->route('chat.show', $conversation);
    }

    public function storeMessage(StoreMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        $conversation->messages()->create([
            'user_id' => $request->user()->id,
            'message_text' => $request->validated()['message_text'],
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

        $conversation->users()->updateExistingPivot($request->user()->id, [
            'last_read_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }
}
