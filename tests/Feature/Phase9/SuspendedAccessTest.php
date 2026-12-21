<?php

namespace Tests\Feature\Phase9;

use Tests\TestCase;

/**
 * A suspended account loses access immediately: sign-in is rejected
 * with an explicit message, and an already-logged-in user is logged
 * out on their next request. Reactivation restores sign-in.
 */
class SuspendedAccessTest extends TestCase
{
    use CreatesPhase9Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();
        $customer->forceFill(['status' => 'suspended'])->save();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_is_logged_out_on_next_request(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        // Signed in and browsing normally...
        $this->actingAs($customer)->get('/dashboard')->assertOk();

        // ...then an admin suspends the account.
        $this->actingAs($admin)->patch('/admin/users/'.$customer->id.'/suspend');

        // The next request logs them out and sends them to sign-in.
        // The user model must be re-read: the in-memory model still
        // says 'active' after the PATCH suspended it.
        $this->actingAs($customer->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($customer->fresh())->get('/admin')->assertRedirect('/login');
    }

    public function test_reactivated_user_can_log_in_again(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();
        $customer->forceFill(['status' => 'suspended'])->save();

        // Reactivate through the service, not through actingAs: an
        // actingAs() call before the login would leave the admin in
        // the test guard and mask who the login authenticated as.
        app(\App\Services\UserManagementService::class)->reactivate($admin, $customer);

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($customer);
    }

    public function test_wrong_password_still_fails_generically(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['status' => 'suspended'])->save();

        // A wrong password on a suspended account must not reveal
        // whether the account exists or is suspended.
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
