<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 11 — Account security settings.
 *
 * Password changes and two-factor authentication run through
 * Fortify's own endpoints (PUT /user/password, POST/DELETE
 * /user/two-factor-authentication, POST
 * /user/confirmed-two-factor-authentication, GET/POST
 * /user/two-factor-recovery-codes). This controller only renders the
 * page and reports the account's current two-factor state; it never
 * handles secrets or codes itself.
 */
class SecurityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Security/Index', [
            'twoFactorEnabled' => $user->two_factor_secret !== null,
            'twoFactorConfirmed' => $user->two_factor_confirmed_at !== null,
        ]);
    }
}
