<?php

namespace Tests\Feature\Phase11;

use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\TestCase;

/**
 * Phase 11 (F3): Fortify throttles login, two-factor and passkey
 * attempts, but leaves POST /forgot-password and POST /register
 * unthrottled. ThrottleAuthPosts caps both at 10 attempts per minute
 * (per email + IP for resets, per IP for registration).
 */
class AuthThrottleTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_register_is_throttled_after_ten_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $response = $this->post('/register', [
                'name' => 'Throttled User '.$i,
                'email' => "throttled-{$i}@example.com",
                'password' => 'password-123',
                'password_confirmation' => 'password-123',
            ]);

            // The first attempt registers and signs in; later ones hit
            // the guest guard and bounce — neither may be a 429.
            $this->assertNotSame(429, $response->getStatusCode(), "Attempt {$i} throttled too early");
        }

        $this->post('/register', [
            'name' => 'Throttled User 10',
            'email' => 'throttled-10@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])->assertStatus(429);
    }

    public function test_forgot_password_is_throttled_after_ten_attempts_for_one_email(): void
    {
        $customer = $this->customer();

        for ($i = 0; $i < 10; $i++) {
            $response = $this->post('/forgot-password', ['email' => $customer->email]);
            $this->assertNotSame(429, $response->getStatusCode(), "Attempt {$i} throttled too early");
        }

        $this->post('/forgot-password', ['email' => $customer->email])->assertStatus(429);
    }

    public function test_forgot_password_throttle_is_per_email(): void
    {
        $first = $this->customer();
        $second = $this->customer();

        for ($i = 0; $i < 10; $i++) {
            $this->post('/forgot-password', ['email' => $first->email]);
        }

        // A different email still has its own budget.
        $response = $this->post('/forgot-password', ['email' => $second->email]);
        $this->assertNotSame(429, $response->getStatusCode());
    }
}
