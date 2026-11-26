<?php

namespace App\Policies;

use App\Models\GameAccount;
use App\Models\User;

class GameAccountPolicy
{
    public function update(User $user, GameAccount $gameAccount): bool
    {
        return $gameAccount->user_id === $user->id;
    }

    public function delete(User $user, GameAccount $gameAccount): bool
    {
        return $gameAccount->user_id === $user->id;
    }
}
