<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user) && ! $conversation->isExpired();
    }

    public function update(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user)
            && $conversation->type !== Conversation::TYPE_PRIVATE
            && ! $conversation->isExpired();
    }

    public function leave(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function vote(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user)
            && $conversation->type === Conversation::TYPE_LOBBY
            && ! $conversation->isExpired();
    }

    public function markAsRead(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }
}
