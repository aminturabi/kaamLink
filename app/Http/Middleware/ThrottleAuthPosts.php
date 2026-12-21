<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 11 — Fortify throttles login, two-factor and passkey attempts,
 * but leaves POST /forgot-password and POST /register unthrottled.
 * Without a limit, anyone can spam password-reset emails (and, with
 * the log mailer, flood the log with reset tokens) or mass-create
 * accounts. This middleware caps both guest POSTs at 10 attempts per
 * minute — per email + IP for password resets, per IP for registration.
 */
class ThrottleAuthPosts
{
    private const MAX_ATTEMPTS = 10;

    private const DECAY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post')) {
            $key = match (true) {
                $request->is('forgot-password') => 'forgot-password:'.Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip(),
                $request->is('register') => 'register:'.$request->ip(),
                default => null,
            };

            if ($key !== null) {
                if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                    abort(429, 'Too many attempts. Please try again in a minute.', [
                        'Retry-After' => (string) RateLimiter::availableIn($key),
                    ]);
                }

                RateLimiter::hit($key, self::DECAY_SECONDS);
            }
        }

        return $next($request);
    }
}
