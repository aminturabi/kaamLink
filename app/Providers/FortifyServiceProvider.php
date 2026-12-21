<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);

        // Phase 9 — a suspended account cannot sign in at all. A wrong
        // password still fails with the generic message (no account
        // enumeration); a correct password on a suspended account gets
        // the explicit suspension message instead. An already-logged-in
        // user who is suspended mid-session is logged out by the
        // EnsureUserIsActive middleware on their next request.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input('email'))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                // Phase 11 — Fortify's custom authenticateUsing path does
                // not fire the guard's Failed event, so a wrong password
                // would leave no audit trace. Log it here (identifier
                // only, never the password that was tried).
                app(AuditLogger::class)->record(
                    $user,
                    'auth.login_failed',
                    User::class,
                    $user?->id,
                    null,
                    null,
                    ['email' => $request->input('email')],
                );

                return null;
            }

            if ($user->status !== 'active') {
                throw ValidationException::withMessages([
                    'email' => __('auth.account_suspended'),
                ]);
            }

            return $user;
        });
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn () => Inertia::render('Auth/Login'));
        Fortify::registerView(fn () => Inertia::render('Auth/Register'));

        // Phase 11 — two-factor challenge and password confirmation must
        // render inside the app (Inertia), not Fortify's default Blade
        // views, or the 2FA flow drops the user out of the app shell.
        Fortify::twoFactorChallengeView(fn () => Inertia::render('Auth/TwoFactorChallenge'));
        Fortify::confirmPasswordView(fn () => Inertia::render('Auth/ConfirmPassword'));

        // Phase 11 — the named 'login' limiter is intentionally NOT
        // defined: config/fortify.php has no login limiter, so Fortify's
        // own pipeline step enforces the same 5/min limit and fires the
        // Lockout event the audit listener records. Defining it here
        // would silently switch throttling back to route middleware and
        // make lockouts unauditable again.

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });

        // Phase 11 — audit-log the sensitive account-security events that
        // previously left no trace: two-factor changes, failed sign-ins
        // and throttle lockouts. Only identifiers are logged, never a
        // password, code or token (AuditLogger also redacts those keys).
        $audit = fn () => app(AuditLogger::class);

        Event::listen(TwoFactorAuthenticationEnabled::class, function ($event) use ($audit): void {
            $audit()->record($event->user, 'auth.two_factor_enabled', User::class, $event->user->id);
        });

        Event::listen(TwoFactorAuthenticationConfirmed::class, function ($event) use ($audit): void {
            $audit()->record($event->user, 'auth.two_factor_confirmed', User::class, $event->user->id);
        });

        Event::listen(TwoFactorAuthenticationDisabled::class, function ($event) use ($audit): void {
            $audit()->record($event->user, 'auth.two_factor_disabled', User::class, $event->user->id);
        });

        Event::listen(RecoveryCodesGenerated::class, function ($event) use ($audit): void {
            $audit()->record($event->user, 'auth.recovery_codes_regenerated', User::class, $event->user->id);
        });

        Event::listen(Failed::class, function (Failed $event) use ($audit): void {
            $user = $event->user instanceof User ? $event->user : null;
            $audit()->record(
                $user,
                'auth.login_failed',
                User::class,
                $user?->id,
                null,
                null,
                ['email' => is_array($event->credentials) ? ($event->credentials['email'] ?? null) : null],
            );
        });

        Event::listen(Lockout::class, function (Lockout $event) use ($audit): void {
            $audit()->record(
                null,
                'auth.locked_out',
                User::class,
                null,
                null,
                null,
                ['email' => $event->request->input('email')],
            );
        });
    }
}
