<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureUserNotBanned;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventPollCookieResurrection;
use App\Http\Middleware\UpdateUserPresence;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(
            StartSession::class,
            PreventPollCookieResurrection::class,
        );

        $middleware->web(
            prepend: [
                PreventPollCookieResurrection::class,
            ],
            append: [
                AuthenticateSession::class,
                UpdateUserPresence::class,
                HandleInertiaRequests::class,
                AddLinkHeadersForPreloadedAssets::class,
            ],
        );

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'not-banned' => EnsureUserNotBanned::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
