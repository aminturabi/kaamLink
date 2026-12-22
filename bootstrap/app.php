<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleAuthPosts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Phase 12 — trust the reverse proxy in front of the app (the
        // host's load balancer / TLS terminator) so HTTPS detection,
        // secure cookies and IP-based throttling see the real client.
        // TRUSTED_PROXIES is a comma-separated list of proxy IPs, or '*'
        // to trust the platform proxy (Render, Railway, shared hosts
        // behind a front-end proxy). Set it to an empty string ONLY if
        // the server is directly exposed to the internet with no proxy
        // in front, otherwise a client could spoof X-Forwarded-For.
        // Hotfix — Laravel only treats the exact STRING '*' as "trust
        // the calling IP"; the array ['*'] is treated as a literal IP
        // that never matches, so the forwarded proto would be ignored
        // and secure cookies would break behind the host proxy. Pass
        // the string when the value is '*'.
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', '*'));
        $middleware->trustProxies(
            at: $trustedProxies === '*'
                ? '*'
                : array_filter(array_map('trim', explode(',', $trustedProxies))),
        );

        $middleware->web(append: [
            SetLocale::class,
            HandleInertiaRequests::class,
            // Phase 9 — logs out a user suspended mid-session.
            EnsureUserIsActive::class,
            // Phase 11 — Fortify leaves /forgot-password and /register
            // unthrottled; cap those guest POSTs here.
            ThrottleAuthPosts::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
