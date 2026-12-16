<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\PartyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserBlockController extends Controller
{
    public function __construct(
        private readonly PartyService $partyService
    ) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        $blocker = $request->user();

        abort_if($user->id === $blocker->id, 422, 'You cannot block yourself.');

        DB::transaction(function () use ($blocker, $user): void {
            UserBlock::firstOrCreate([
                'blocker_id' => $blocker->id,
                'blocked_id' => $user->id,
            ]);

            Friendship::query()
                ->where(function ($q) use ($blocker, $user) {
                    $q->where('user_id', $blocker->id)->where('friend_id', $user->id);
                })
                ->orWhere(function ($q) use ($blocker, $user) {
                    $q->where('user_id', $user->id)->where('friend_id', $blocker->id);
                })
                ->delete();

            $this->partyService->handleBlockBetween($blocker, $user);
        });

        return back()->with('success', "{$user->name} has been blocked.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        UserBlock::query()
            ->where('blocker_id', $request->user()->id)
            ->where('blocked_id', $user->id)
            ->delete();

        return back()->with('success', "{$user->name} has been unblocked.");
    }
}
