<?php

namespace Tests\Feature\Phase8;

use App\Models\CommissionSettlement;
use App\Services\CommissionService;
use App\Services\SettlementService;
use Tests\TestCase;

class FinancialPrivacyTest extends TestCase
{
    use CreatesPhase8Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_customer_sees_payments_but_never_the_commission_split(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $finance = app(CommissionService::class)->financeForBooking($booking, $customer);

        $this->assertNotNull($finance);
        $this->assertArrayHasKey('payments', $finance);
        $this->assertArrayNotHasKey('commission', $finance);
        $this->assertArrayNotHasKey('reversal', $finance);
    }

    public function test_worker_sees_their_own_split_but_not_another_workers(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $otherWorker = $this->secondWorker();

        $own = app(CommissionService::class)->financeForBooking($booking, $worker->user);
        $this->assertNotNull($own);
        $this->assertArrayHasKey('commission', $own);
        $this->assertSame('1000.00', (string) $own['commission']['commission_amount']);

        $other = app(CommissionService::class)->financeForBooking($booking, $otherWorker->user);
        $this->assertNull($other);
    }

    public function test_worker_earnings_page_shows_only_their_own_numbers(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $otherWorker = $this->secondWorker();

        $this->actingAs($otherWorker->user)
            ->get('/worker/earnings')
            ->assertOk()
            ->assertDontSee($booking->booking_number);
    }

    public function test_worker_cannot_view_another_workers_settlement(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $entry = $this->commissionFor($booking);
        $otherWorker = $this->secondWorker();

        $settlement = app(SettlementService::class)->createSettlement($worker, $admin, [$entry->id]);

        $this->assertFalse($otherWorker->user->can('view', $settlement));
        $this->assertTrue($worker->user->can('view', $settlement));
    }

    public function test_admin_staff_cannot_open_the_finance_page(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)
            ->get('/admin/finance')
            ->assertForbidden();
    }

    public function test_finance_page_is_empty_state_before_any_completion(): void
    {
        $admin = $this->adminUser();

        $summary = app(CommissionService::class)->platformSummary();
        $this->assertSame(0.0, $summary['gross_amount']);
        $this->assertSame(0.0, $summary['commission_amount']);
        $this->assertSame(0, $summary['entries_count']);

        $this->actingAs($admin)
            ->get('/admin/finance')
            ->assertOk();
    }
}
