<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBanned()) {
            $reason = $user->ban_reason ?: 'Violation of community guidelines.';
            $until = $user->banned_until->format('Y-m-d H:i');

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => "Your account is banned until {$until}. Reason: {$reason}",
                ]);
        }

        return $next($request);
    }
}
