<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventPollCookieResurrection
{
    /**
     * Prevent read-only background poll responses from re-emitting unchanged
     * session/XSRF Set-Cookie headers, which could otherwise resurrect cookies
     * that the user just cleared while a poll request was in flight.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionCookieName = (string) config('session.cookie');
        $hadSessionCookie = $request->cookies->has($sessionCookieName);
        $hadXsrfCookie = $request->cookies->has('XSRF-TOKEN');

        $response = $next($request);

        if (
            ! $request->isMethod('GET')
            || ! $response->isSuccessful()
            || ! $request->user()
            || ! $request->hasSession()
            || ! $this->isBackgroundPoll($request)
        ) {
            return $response;
        }

        $sessionUnchanged = $hadSessionCookie
            && $request->cookies->get($sessionCookieName) === $request->session()->getId();

        if (! $sessionUnchanged) {
            return $response;
        }

        foreach ($response->headers->getCookies() as $cookie) {
            $name = $cookie->getName();

            if ($name === $sessionCookieName || ($hadXsrfCookie && $name === 'XSRF-TOKEN')) {
                $response->headers->removeCookie($name, $cookie->getPath(), $cookie->getDomain());
            }
        }

        return $response;
    }

    private function isBackgroundPoll(Request $request): bool
    {
        if ($request->routeIs('chat.poll', 'queue.status')) {
            return true;
        }

        return $request->header('X-Inertia') === 'true'
            && $request->header('X-Inertia-Partial-Data') === 'auth';
    }
}
