<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 9 — A suspended user's access is revoked immediately, not
 * just at the next login. If a user is suspended while already
 * logged in, this middleware logs them out on their next request
 * and sends them to the sign-in page. Login itself is rejected in
 * FortifyServiceProvider::authenticateUsing.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('auth.account_suspended'));
        }

        return $next($request);
    }
}
