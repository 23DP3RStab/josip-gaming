<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        $activeLobby = $user ? $user->conversations()
            ->where('type', 'lobby')
            ->first() : null;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
                'gameAccounts' => $user ? $user->gameAccounts : [],
                'activeLobby' => $activeLobby,
                'conversations' => $user ? $user->conversations()->with(['messages' => function($q) {
                    $q->latest()->limit(1);
                }])->get()->map(function($conv) use ($user) {
                    $lastMsg = $conv->messages->first();
                    $pivot = $conv->users->find($user->id)->pivot;
                    $conv->has_unread = $lastMsg && (!$pivot->last_read_at || $lastMsg->created_at > $pivot->last_read_at);
                    return $conv;
                }) : [],
            ],
        ];
    }
}
