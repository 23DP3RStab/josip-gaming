<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Carbon\Carbon;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $currentChatId = $request->route('conversation')?->id;

        $activeLobby = $user ? $user->conversations()
            ->where('type', 'lobby')
            ->with(['messages' => fn($q) => $q->latest()->limit(1)])
            ->first() : null;

        if ($activeLobby && $user) {
            $lastMsg = $activeLobby->messages->first();
            $pivot = $activeLobby->users->find($user->id)->pivot;
            $isCurrentPage = $currentChatId == $activeLobby->id;

            $activeLobby->has_unread = !$isCurrentPage &&
                $lastMsg &&
                $lastMsg->user_id !== $user->id &&
                (!$pivot->last_read_at || Carbon::parse($lastMsg->created_at)->gt(Carbon::parse($pivot->last_read_at)));
        }

        $conversations = $user ? $user->conversations()
            ->with(['messages' => fn($q) => $q->latest()->limit(1), 'users'])
            ->get()
            ->map(function($conv) use ($user, $currentChatId) {
                $lastMsg = $conv->messages->first();
                $pivot = $conv->users->find($user->id)->pivot;
                $conv->latest_message_at = $lastMsg ? $lastMsg->created_at : $conv->created_at;
                $isCurrentPage = $currentChatId == $conv->id;

                if ($conv->type === 'private') {
                    $otherUser = $conv->users->firstWhere('id', '!=', $user->id);
                    $conv->game_name = $otherUser ? $otherUser->name : 'Private Chat';
                }

                $conv->has_unread = !$isCurrentPage &&
                    $lastMsg &&
                    $lastMsg->user_id !== $user->id &&
                    (!$pivot->last_read_at || Carbon::parse($lastMsg->created_at)->gt(Carbon::parse($pivot->last_read_at)));

                return $conv;
            })
            ->sortByDesc('latest_message_at')
            ->values() : [];

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'role' => $user ? $user->role : null,
                'games' => \App\Models\Game::with('ranks')->get(),
                'gameAccounts' => $user ? $user->gameAccounts()->with(['game', 'rank'])->get() : [],
                'activeLobby' => $activeLobby,
                'conversations' => $conversations,
                'friends' => $user ? $user->friends : [],
                'pendingRequests' => $user ? $user->receivedFriendships()->where('status', 'pending')->with('user')->get() : [],
            ],
        ];
    }
}
