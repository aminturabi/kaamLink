<?php

namespace Tests\Feature\Phase11;

use App\Models\AuditLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Phase 11 (F11): Fortify two-factor authentication was enabled
 * server-side but had NO user interface — no page, no nav link, no
 * way for any user (admin included) to turn it on. The Security page
 * (/security) wires Fortify's own endpoints into the app: password
 * change, 2FA enable/confirm/disable, recovery codes. Every 2FA
 * state change is audit-logged (F5).
 */
class SecurityTwoFactorTest extends TestCase
{
    private function passwordConfirmedSession(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
    }

    private function otpFor(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));
    }

    public function test_security_page_requires_sign_in(): void
    {
        $this->get('/security')->assertRedirect('/login');
    }

    public function test_security_page_renders_for_a_signed_in_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->actingAs($user)->get('/security')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Security/Index')
                ->where('twoFactorEnabled', false)
                ->where('twoFactorConfirmed', false)
            );
    }

    public function test_enabling_two_factor_requires_a_recent_password_confirmation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->actingAs($user)
            ->post('/user/two-factor-authentication')
            ->assertRedirect('/user/confirm-password');

        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_confirm_password_page_renders_inside_the_app(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->actingAs($user)->get('/user/confirm-password')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ConfirmPassword'));
    }

    public function test_enable_then_confirm_two_factor(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/two-factor-authentication');

        $user = $user->fresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertTrue(AuditLog::where('action', 'auth.two_factor_enabled')->exists());

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', ['code' => $this->otpFor($user)]);

        $user = $user->fresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertTrue(AuditLog::where('action', 'auth.two_factor_confirmed')->exists());
        $this->assertStringNotContainsString(
            decrypt($user->two_factor_secret),
            json_encode(AuditLog::where('action', 'auth.two_factor_confirmed')->first()->toArray())
        );
    }

    public function test_confirm_with_a_wrong_code_fails(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/two-factor-authentication');

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            // Fortify validates the confirm code into the
            // 'confirmTwoFactorAuthentication' error bag.
            ->assertSessionHasErrors('code', null, 'confirmTwoFactorAuthentication');

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }

    public function test_recovery_codes_are_available_after_confirmation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/two-factor-authentication');
        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', ['code' => $this->otpFor($user)]);

        $response = $this->passwordConfirmedSession()->actingAs($user)
            ->getJson('/user/two-factor-recovery-codes');

        $response->assertOk();
        $this->assertCount(8, $response->json());
    }

    public function test_disable_two_factor_clears_the_secret_and_is_audited(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/two-factor-authentication');
        $this->passwordConfirmedSession()->actingAs($user)
            ->post('/user/confirmed-two-factor-authentication', ['code' => $this->otpFor($user)]);

        $this->passwordConfirmedSession()->actingAs($user)
            ->delete('/user/two-factor-authentication');

        $user = $user->fresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertTrue(AuditLog::where('action', 'auth.two_factor_disabled')->exists());
    }

    public function test_login_with_confirmed_two_factor_requires_the_challenge_code(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $secret = app(Google2FA::class)->generateSecretKey();
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        // Correct password alone lands on the challenge page.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/two-factor-challenge');

        $this->assertGuest();

        // The challenge page renders inside the app.
        $this->get('/two-factor-challenge')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/TwoFactorChallenge'));

        // The current authenticator code completes the sign-in.
        $this->post('/two-factor-challenge', [
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }
}
