<?php

namespace Tests\Feature\Phase11;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Password;
use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\TestCase;

/**
 * Phase 11 (F5): audit-log gaps. Password changes/resets, failed
 * logins and lockouts left no trace. Every sensitive auth event must
 * now leave an audit row — without ever logging a secret.
 */
class AuthAuditLogTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_failed_login_is_audit_logged_without_the_password(): void
    {
        $customer = $this->customer();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $log = AuditLog::where('action', 'auth.login_failed')->firstOrFail();
        $this->assertSame($customer->id, $log->actor_id);
        $this->assertSame($customer->email, $log->metadata['email'] ?? null);
        $this->assertStringNotContainsString('wrong-password', json_encode($log->toArray()));
    }

    public function test_repeated_failed_logins_produce_a_lockout_audit_row(): void
    {
        $customer = $this->customer();

        // Five failed attempts fill the 5/min budget; the sixth hits
        // Fortify's EnsureLoginIsNotThrottled step, which fires the
        // Lockout event the audit listener records.
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $customer->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email'); // throttle message

        $this->assertTrue(
            AuditLog::where('action', 'auth.locked_out')->exists(),
            'No auth.locked_out audit row after repeated failed logins'
        );
        $this->assertGuest();
    }

    public function test_password_change_is_audit_logged(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->put('/user/password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $log = AuditLog::where('action', 'auth.password_changed')->firstOrFail();
        $this->assertSame($customer->id, $log->actor_id);
        $this->assertStringNotContainsString('new-password-123', json_encode($log->toArray()));

        // The new password actually works: sign out, then sign in with it.
        $this->post('/logout');
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'new-password-123',
        ]);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_password_reset_is_audit_logged(): void
    {
        $customer = $this->customer();
        $token = Password::createToken($customer);

        $this->post('/reset-password', [
            'email' => $customer->email,
            'token' => $token,
            'password' => 'reset-password-123',
            'password_confirmation' => 'reset-password-123',
        ]);

        $log = AuditLog::where('action', 'auth.password_reset')->firstOrFail();
        $this->assertSame($customer->id, $log->actor_id);
        $this->assertStringNotContainsString('reset-password-123', json_encode($log->toArray()));
    }
}
