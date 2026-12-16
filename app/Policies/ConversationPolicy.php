<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->canAccess($user);
    }

    public function sendMessage(User $user, Conversation $conversation): Response
    {
        if (! $conversation->canAccess($user)) {
            return Response::deny('You do not have access to this conversation.');
        }

        if ($conversation->isLocked()) {
            return Response::deny('This conversation is closed.');
        }

        if ($conversation->type !== Conversation::TYPE_REPORT && $user->isMuted()) {
            return Response::deny('You are currently chat-muted.');
        }

        if ($conversation->type === Conversation::TYPE_PRIVATE) {
            $otherUserId = $conversation->users()
                ->where('users.id', '!=', $user->id)
                ->value('users.id');

            if ($otherUserId !== null && $user->hasBlockBetween((int) $otherUserId)) {
                return Response::deny('Messaging is unavailable because a block is active between you.');
            }
        }

        return Response::allow();
    }

    public function update(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user)
            && ! $user->isLowTrust()
            && ! in_array($conversation->type, [Conversation::TYPE_PRIVATE, Conversation::TYPE_REPORT], true)
            && ! $conversation->isLocked();
    }

    public function leave(User $user, Conversation $conversation): bool
    {
        if ($conversation->type === Conversation::TYPE_REPORT) {
            return $conversation->isClosed()
                && $conversation->report?->reporter_id === $user->id;
        }

        return $conversation->hasParticipant($user);
    }

    public function vote(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user)
            && $conversation->type === Conversation::TYPE_LOBBY
            && ! $conversation->isLocked();
    }

    public function markAsRead(User $user, Conversation $conversation): bool
    {
        return $conversation->canAccess($user);
    }
}
