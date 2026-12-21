<?php

namespace Tests\Feature\Phase9;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogViewerTest extends TestCase
{
    use CreatesPhase9Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_viewer_shows_a_known_action_and_filters_by_it(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        $this->actingAs($admin)->patch('/admin/users/'.$customer->id.'/suspend');

        $this->actingAs($admin)
            ->get('/admin/audit-logs?action=user.suspended')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'user.suspended')
                ->where('logs.data.0.actor_name', $admin->name)
            );

        // A different action filter finds nothing.
        $this->actingAs($admin)
            ->get('/admin/audit-logs?action=user.reactivated')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    }

    public function test_viewer_filters_by_actor_and_date_range(): void
    {
        $admin = $this->adminUser();
        $customer = $this->customer();

        $this->actingAs($admin)->patch('/admin/users/'.$customer->id.'/suspend');

        // Actor search by name.
        $this->actingAs($admin)
            ->get('/admin/audit-logs?actor='.urlencode($admin->name))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));

        // Actor search by someone else finds nothing.
        $this->actingAs($admin)
            ->get('/admin/audit-logs?actor=does-not-exist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));

        // Today's date range includes the entry; tomorrow's excludes it.
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $this->actingAs($admin)
            ->get('/admin/audit-logs?from='.$today.'&to='.$today)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));

        $this->actingAs($admin)
            ->get('/admin/audit-logs?from='.$tomorrow)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    }

    public function test_admin_staff_can_view_audit_logs_but_customers_cannot(): void
    {
        $staff = $this->staffUser();
        $customer = $this->customer();

        $this->actingAs($staff)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($customer)->get('/admin/audit-logs')->assertForbidden();
    }
}
