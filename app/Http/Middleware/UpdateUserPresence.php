<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateUserPresence
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $request->routeIs('logout')) {
            $now = now();

            if ($user->last_seen_at === null || $user->last_seen_at->lte($now->copy()->subSeconds(30))) {
                User::whereKey($user->id)->update(['last_seen_at' => $now]);
                $user->last_seen_at = $now;
            }
        }

        return $next($request);
    }
}
