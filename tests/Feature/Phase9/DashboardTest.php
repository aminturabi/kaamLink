<?php

namespace Tests\Feature\Phase9;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesPhase9Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_dashboard_counts_match_the_real_database(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $booking] = $this->completedBookingWithAmount(10000, 10);
        $this->reviewFor($booking, $customer, $worker, 5, 'Great work');
        $this->complaintFor($booking, $customer, 'other', 'A problem.');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Index')
                ->where('stats.workers_total', 1)
                ->where('stats.workers_published', 1)
                ->where('workers.pending_verification', 0)
                ->where('workers.approved', 1)
                ->where('workers.published', 1)
                ->where('usersByRole.customer', 1)
                ->where('usersByRole.worker', 1)
                ->where('usersByRole.super_admin', 2)
                ->where('bookingsByStatus.completed', 1)
                ->where('requestsByStatus.assigned', 1)
                ->where('complaints.open', 1)
                ->where('actionNeeded.complaints_open', 1)
                ->where('actionNeeded.workers_pending_verification', 0)
                ->has('recentReviews', 1)
                ->where('recentReviews.0.rating', 5)
                ->where('finance.gross_amount', 10000)
                ->where('finance.commission_amount', 1000)
                ->where('finance.commission_owed', 1000)
                ->where('finance.commission_collected', 0)
                ->where('finance.pending_settlements', 0)
            );
    }

    public function test_dashboard_empty_state_shows_zeros(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Index')
                ->where('stats.workers_total', 0)
                ->where('workers.pending_verification', 0)
                ->where('usersByRole.customer', 0)
                ->where('usersByRole.suspended', 0)
                ->where('complaints.open', 0)
                ->has('recentReviews', 0)
                ->where('finance.gross_amount', 0)
                ->where('finance.commission_amount', 0)
                ->where('finance.commission_owed', 0)
                ->has('recentLogs', 0)
            );
    }

    public function test_non_admin_gets_403_on_dashboard(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_staff_dashboard_hides_finance_and_user_counts(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Index')
                ->where('finance', null)
                ->where('usersByRole', null)
                ->where('stats.workers_total', 0)
            );
    }
}
