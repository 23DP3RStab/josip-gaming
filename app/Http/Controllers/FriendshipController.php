<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FriendshipController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('query', ''));

        if (mb_strlen($query) < 2) {
            return response()->json([]);
        }

        $user = $request->user();
        $userId = $user->id;

        $relatedUserIds = Friendship::query()
            ->where('user_id', $userId)
            ->orWhere('friend_id', $userId)
            ->get(['user_id', 'friend_id'])
            ->flatMap(fn (Friendship $f) => [$f->user_id, $f->friend_id])
            ->merge($user->blockedRelationUserIds())
            ->push($userId)
            ->unique()
            ->all();

        $users = User::query()
            ->where('name', 'LIKE', "%{$query}%")
            ->whereNotIn('id', $relatedUserIds)
            ->limit(8)
            ->get(['id', 'name']);

        return response()->json($users);
    }

    public function sendRequest(Request $request, User $user): RedirectResponse
    {
        $sender = $request->user();
        $senderId = $sender->id;

        abort_if($user->id === $senderId, 422, 'You cannot send a friend request to yourself.');

        if ($sender->hasBlockBetween($user)) {
            return back()->with('error', 'You cannot send a friend request to this player.');
        }

        if ($sender->isLowTrust()) {
            $sentLast24h = Friendship::query()
                ->where('user_id', $senderId)
                ->where('created_at', '>=', now()->subDay())
                ->count();

            if ($sentLast24h >= Friendship::LOW_TRUST_DAILY_REQUEST_LIMIT) {
                return back()->with(
                    'error',
                    'Low Trust accounts can send up to '.Friendship::LOW_TRUST_DAILY_REQUEST_LIMIT.' friend requests per 24 hours.'
                );
            }
        }

        $exists = Friendship::query()
            ->where(function ($q) use ($senderId, $user) {
                $q->where('user_id', $senderId)->where('friend_id', $user->id);
            })
            ->orWhere(function ($q) use ($senderId, $user) {
                $q->where('user_id', $user->id)->where('friend_id', $senderId);
            })
            ->exists();

        if (! $exists) {
            Friendship::create([
                'user_id' => $senderId,
                'friend_id' => $user->id,
                'status' => Friendship::STATUS_PENDING,
            ]);
        }

        return back()->with('success', 'Friend request sent.');
    }

    public function acceptRequest(Friendship $friendship): RedirectResponse
    {
        Gate::authorize('accept', $friendship);

        $friendship->loadMissing(['user', 'friend']);
        if ($friendship->user && $friendship->friend && $friendship->user->hasBlockBetween($friendship->friend)) {
            $friendship->delete();

            return back()->with('error', 'Cannot accept friend request while a block is active.');
        }

        $friendship->update(['status' => Friendship::STATUS_ACCEPTED]);

        return back()->with('success', 'Friend request accepted.');
    }

    public function declineRequest(Friendship $friendship): RedirectResponse
    {
        Gate::authorize('decline', $friendship);

        $friendship->delete();

        return back();
    }
}
