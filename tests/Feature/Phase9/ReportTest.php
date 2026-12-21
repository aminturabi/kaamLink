<?php

namespace Tests\Feature\Phase9;

use App\Models\WorkerProfile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use CreatesPhase9Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_bookings_report_filters_by_status(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $completed] = $this->completedBookingWithAmount(10000, 10);
        [$customer2, $worker2, $admin3, $pending] = $this->freshAcceptedBooking();

        $this->actingAs($admin)
            ->get('/admin/reports/bookings?status=completed')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Bookings')
                ->where('rows.total', 1)
                ->where('rows.data.0.booking_number', $completed->booking_number)
            );

        $this->actingAs($admin)
            ->get('/admin/reports/bookings?status=accepted')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rows.total', 1));
    }

    public function test_csv_export_contains_exactly_the_filtered_rows_and_no_private_data(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $completed] = $this->completedBookingWithAmount(10000, 10);
        [$customer2, $worker2, $admin3, $pending] = $this->freshAcceptedBooking();

        $response = $this->actingAs($admin)->get('/admin/reports/bookings/export?status=completed');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringContainsString($completed->booking_number, $content);
        $this->assertStringNotContainsString($pending->booking_number, $content);
        // No private contact data in the export.
        $this->assertStringNotContainsString($customer->phone, $content);
        $this->assertStringNotContainsString($customer->email, $content);
        $this->assertStringNotContainsString('0302', $content);
        $this->assertStringNotContainsString('0303', $content);
        // Exactly one data row plus the header.
        $lines = array_filter(explode("\n", trim($content)));
        $this->assertCount(2, $lines);

        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
    }

    public function test_finance_report_totals_match_the_ledger(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $booking] = $this->completedBookingWithAmount(10000, 10);

        $this->actingAs($admin)
            ->get('/admin/reports/finance')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Finance')
                ->where('totals.gross_amount', 10000)
                ->where('totals.commission_amount', 1000)
                ->where('totals.commission_owed', 1000)
                ->where('totals.commission_collected', 0)
                ->where('totals.entries_count', 1)
                ->where('rows.total', 1)
            );
    }

    public function test_workers_report_filters_by_verification_status(): void
    {
        $admin = $this->adminUser();
        $this->publishedElectricianInMardan();
        $pending = WorkerProfile::factory()->create([
            'user_id' => $this->workerUser()->id,
            'display_name' => 'Pending Plumber',
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports/workers?verification_status=pending_review')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Workers')
                ->where('rows.total', 1)
                ->where('rows.data.0.display_name', 'Pending Plumber')
            );
    }

    public function test_complaints_report_filters_by_status(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $booking] = $this->completedBookingWithAmount(10000, 10);
        $this->complaintFor($booking, $customer, 'other', 'A problem.');

        $this->actingAs($admin)
            ->get('/admin/reports/complaints?status=open')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Complaints')
                ->where('rows.total', 1)
            );

        $this->actingAs($admin)
            ->get('/admin/reports/complaints?status=resolved')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rows.total', 0));
    }

    public function test_non_admin_gets_403_on_reports_and_exports(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get('/admin/reports')->assertForbidden();
        $this->actingAs($customer)->get('/admin/reports/bookings')->assertForbidden();
        $this->actingAs($customer)->get('/admin/reports/bookings/export')->assertForbidden();
        $this->actingAs($customer)->get('/admin/reports/finance')->assertForbidden();
    }

    public function test_admin_staff_cannot_view_the_finance_report(): void
    {
        $staff = $this->staffUser();

        // Staff can see the operational reports (reports.view)...
        $this->actingAs($staff)->get('/admin/reports/bookings')->assertOk();
        // ...but not the finance report (commissions.manage).
        $this->actingAs($staff)->get('/admin/reports/finance')->assertForbidden();
        $this->actingAs($staff)->get('/admin/reports/finance/export')->assertForbidden();
    }

    public function test_invalid_filter_values_are_ignored_not_errors(): void
    {
        $admin = $this->adminUser();
        [$customer, $worker, $admin2, $booking] = $this->completedBookingWithAmount(10000, 10);

        // An unknown status is treated as "no status filter", not a 500.
        $this->actingAs($admin)
            ->get('/admin/reports/bookings?status=bogus')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('rows.total', 1));

        $this->actingAs($admin)
            ->get('/admin/reports/bookings/export?status=bogus')
            ->assertOk();
    }
}
