<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Choose the page language on every web request.
        $middleware->web(append: [
            SetLocale::class,
        ]);

        // Safety headers on every page (app/Http/Middleware/SecurityHeaders.php).
        // Prepended so it runs before the session starts (it may mark the cookie "secure").
        $middleware->web(prepend: [
            SecurityHeaders::class,
        ]);

        // Run SetLocale BEFORE route-model binding, so a "place not found" 404 page
        // is shown in the visitor's language (and still after the session has started).
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: SetLocale::class,
        );

        // Sharing through an https tunnel (cloudflared): the tunnel runs on this Mac and forwards
        // requests from 127.0.0.1 with "X-Forwarded-Proto: https" and the public host name.
        // We trust those headers ONLY from this computer, so links, CSS/JS and the PWA use the
        // public https address. Requests from anywhere else cannot fake these headers.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // "admin" = only admins, everybody else gets a 404 (app/Http/Middleware/EnsureAdmin.php).
        $middleware->alias(['admin' => EnsureAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
