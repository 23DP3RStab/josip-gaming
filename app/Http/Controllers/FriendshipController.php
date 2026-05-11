<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Friendship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FriendshipController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('query');
        if (strlen($query) < 2) return response()->json([]);

        $users = User::where('name', 'LIKE', "%{$query}%")
            ->where('id', '!=', Auth::id())
            ->limit(5)
            ->get(['id', 'name']);

        return response()->json($users);
    }

    public function sendRequest(User $user)
    {
        $exists = Friendship::where(function($q) use ($user) {
            $q->where('user_id', Auth::id())->where('friend_id', $user->id);
        })->orWhere(function($q) use ($user) {
            $q->where('user_id', $user->id)->where('friend_id', Auth::id());
        })->first();

        if (!$exists) {
            Friendship::create([
                'user_id' => Auth::id(),
                'friend_id' => $user->id,
                'status' => 'pending'
            ]);
        }

        return back();
    }

    public function acceptRequest(Friendship $friendship)
    {
        if ($friendship->friend_id !== Auth::id()) abort(403);
        $friendship->update(['status' => 'accepted']);
        return back();
    }

    public function declineRequest(Friendship $friendship)
    {
        if ($friendship->friend_id !== Auth::id() && $friendship->user_id !== Auth::id()) abort(403);
        $friendship->delete();
        return back();
    }
}
