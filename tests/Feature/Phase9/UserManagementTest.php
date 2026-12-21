<?php

namespace Tests\Feature\Phase9;

use App\Models\User;
use App\Services\UserManagementService;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CreatesPhase9Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_super_admin_can_list_and_filter_users(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();
        $this->workerUser();

        $this->actingAs($admin)
            ->get('/admin/users?role=customer')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.email', $customer->email)
            );

        $this->actingAs($admin)
            ->get('/admin/users?search='.$customer->name)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
    }

    public function test_user_show_page_never_exposes_phone(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        $this->assertNotNull($customer->phone);

        $this->actingAs($admin)
            ->get('/admin/users/'.$customer->id)
            ->assertOk()
            ->assertDontSee($customer->phone)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Show')
                ->where('user', fn ($user) => ! collect($user)->has('phone'))
                ->where('user.email', $customer->email)
            );
    }

    public function test_admin_staff_cannot_access_user_management(): void
    {
        $staff = $this->staffUser();
        $customer = $this->customer();

        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users/'.$customer->id)->assertForbidden();
        $this->actingAs($staff)->patch('/admin/users/'.$customer->id.'/suspend')->assertForbidden();
    }

    public function test_suspend_is_audit_logged_and_blocks_access(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        $this->actingAs($admin)
            ->patch('/admin/users/'.$customer->id.'/suspend')
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.suspended',
            'entity_id' => $customer->id,
            'actor_id' => $admin->id,
        ]);

        // A suspended user is logged out on their next request. The
        // user model must be re-read from the database: the in-memory
        // model still says 'active' after the PATCH suspended it.
        $this->actingAs($customer->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_reactivate_restores_access(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();
        $customer->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($admin)
            ->patch('/admin/users/'.$customer->id.'/reactivate')
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'status' => 'active']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.reactivated', 'entity_id' => $customer->id]);

        // The in-memory model still says 'suspended' after the PATCH
        // reactivated it, so re-read it before acting as the user.
        $this->actingAs($customer->fresh())->get('/dashboard')->assertOk();
    }

    public function test_super_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->patch('/admin/users/'.$admin->id.'/suspend')
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);
    }

    public function test_last_super_admin_guard_blocks_suspension(): void
    {
        // The guard lives in the service: with only one active
        // super_admin in the system, suspending them is refused even
        // when the caller is not that account (e.g. if staff.manage
        // is ever granted to another role).
        $admin = $this->adminUser();
        $staff = $this->staffUser();

        try {
            app(UserManagementService::class)->suspend($staff, $admin);
            $this->fail('Expected the last-super-admin guard to refuse.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'status' => 'active']);
    }

    public function test_super_admin_can_change_a_role_and_it_is_audit_logged(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        $this->actingAs($admin)
            ->patch('/admin/users/'.$customer->id.'/role', ['role' => 'worker'])
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->hasRole('worker'));
        $this->assertFalse($customer->fresh()->hasRole('customer'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.role_changed', 'entity_id' => $customer->id]);
    }

    public function test_role_change_rejects_super_admin_and_self(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        // super_admin can never be assigned from the panel (a web
        // validation failure redirects back with errors, not a 422).
        $this->actingAs($admin)
            ->patch('/admin/users/'.$customer->id.'/role', ['role' => 'super_admin'])
            ->assertRedirect()
            ->assertSessionHasErrors('role');

        // A super_admin's own role cannot be changed from the panel.
        $this->actingAs($admin)
            ->patch('/admin/users/'.$admin->id.'/role', ['role' => 'customer'])
            ->assertForbidden();

        // Nobody can change their own role.
        $staff = $this->staffUser();
        $this->actingAs($staff)
            ->patch('/admin/users/'.$staff->id.'/role', ['role' => 'customer'])
            ->assertForbidden();

        $this->assertTrue($customer->fresh()->hasRole('customer'));
    }

    public function test_suspending_a_second_super_admin_is_allowed(): void
    {
        $admin = $this->adminUser();
        $second = User::factory()->create([
            'phone' => '0309'.fake()->unique()->numerify('#######'),
            'email' => 'admin2-'.fake()->unique()->word().'@example.com',
        ]);
        $second->assignRole('super_admin');

        $this->actingAs($admin)
            ->patch('/admin/users/'.$second->id.'/suspend')
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $second->id, 'status' => 'suspended']);
    }
}
