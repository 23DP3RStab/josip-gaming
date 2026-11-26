<?php

namespace App\Policies;

use App\Models\Friendship;
use App\Models\User;

class FriendshipPolicy
{
    public function accept(User $user, Friendship $friendship): bool
    {
        return $friendship->friend_id === $user->id
            && $friendship->status === Friendship::STATUS_PENDING;
    }

    public function decline(User $user, Friendship $friendship): bool
    {
        return $friendship->friend_id === $user->id
            || $friendship->user_id === $user->id;
    }
}
