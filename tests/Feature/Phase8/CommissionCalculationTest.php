<?php

namespace Tests\Feature\Phase8;

use App\Enums\BookingStatus;
use App\Enums\CommissionRuleScope;
use App\Models\CommissionRule;
use App\Models\CommissionTransaction;
use App\Services\BookingService;
use App\Services\CommissionService;
use Tests\TestCase;

class CommissionCalculationTest extends TestCase
{
    use CreatesPhase8Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_global_rule_computes_commission_from_final_amount(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $entry = $this->commissionFor($booking);
        $this->assertNotNull($entry);
        $this->assertSame('10000.00', (string) $entry->gross_amount);
        $this->assertSame('10.00', (string) $entry->commission_rate);
        $this->assertSame('1000.00', (string) $entry->commission_amount);
        $this->assertSame('9000.00', (string) $entry->worker_amount);
        $this->assertSame($booking->worker_profile_id, $entry->worker_profile_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'commission.recorded']);
    }

    public function test_no_active_rule_means_no_commission_entry(): void
    {
        // No rule created at all: the booking completes, the amount is
        // stored, but nothing is recorded on the ledger.
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, null);

        $this->assertSame('10000.00', (string) $booking->final_amount);
        $this->assertNull($this->commissionFor($booking));
        $this->assertDatabaseCount('commission_transactions', 0);
    }

    public function test_no_final_amount_means_no_commission_entry(): void
    {
        $this->globalRule(10);

        // Complete without supplying an amount.
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $this->assertNull($booking->final_amount);
        $this->assertNull($this->commissionFor($booking));
    }

    public function test_category_rule_beats_global_rule(): void
    {
        $this->globalRule(10);
        CommissionRule::factory()->create([
            'name' => 'Home Services 20%',
            'scope' => CommissionRuleScope::Category,
            'occupation_category_id' => $this->category->id,
            'percentage' => 20,
            'is_active' => true,
        ]);

        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, null);

        $entry = $this->commissionFor($booking);
        $this->assertNotNull($entry);
        $this->assertSame('20.00', (string) $entry->commission_rate);
        $this->assertSame('2000.00', (string) $entry->commission_amount);
    }

    public function test_location_rule_beats_global_rule(): void
    {
        $this->globalRule(10);
        CommissionRule::factory()->create([
            'name' => 'Mardan 5%',
            'scope' => CommissionRuleScope::Location,
            'location_id' => $this->mardan->id,
            'percentage' => 5,
            'is_active' => true,
        ]);

        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, null);

        $entry = $this->commissionFor($booking);
        $this->assertNotNull($entry);
        $this->assertSame('5.00', (string) $entry->commission_rate);
        $this->assertSame('500.00', (string) $entry->commission_amount);
    }

    public function test_category_location_rule_beats_category_rule(): void
    {
        $this->globalRule(10);
        CommissionRule::factory()->create([
            'name' => 'Home Services 20%',
            'scope' => CommissionRuleScope::Category,
            'occupation_category_id' => $this->category->id,
            'percentage' => 20,
            'is_active' => true,
        ]);
        CommissionRule::factory()->create([
            'name' => 'Home Services in Mardan 25%',
            'scope' => CommissionRuleScope::CategoryLocation,
            'occupation_category_id' => $this->category->id,
            'location_id' => $this->mardan->id,
            'percentage' => 25,
            'is_active' => true,
        ]);

        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, null);

        $entry = $this->commissionFor($booking);
        $this->assertNotNull($entry);
        $this->assertSame('25.00', (string) $entry->commission_rate);
    }

    public function test_future_rule_is_not_yet_effective(): void
    {
        $this->globalRule(10);
        CommissionRule::factory()->create([
            'name' => 'Future 50%',
            'scope' => CommissionRuleScope::Global,
            'percentage' => 50,
            'effective_from' => now()->addDay()->toDateString(),
            'is_active' => true,
        ]);

        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, null);

        $entry = $this->commissionFor($booking);
        $this->assertNotNull($entry);
        $this->assertSame('10.00', (string) $entry->commission_rate);
    }

    public function test_recording_twice_cannot_create_two_entries(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $service = app(CommissionService::class);
        $first = $service->recordForCompletedBooking($booking);
        $second = $service->recordForCompletedBooking($booking);

        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('commission_transactions', 1);
    }

    public function test_disputed_then_cancelled_booking_records_a_reversal(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);
        $service = app(BookingService::class);

        $service->transitionBooking($booking, BookingStatus::Disputed, $customer, 'Work was poor.');
        $service->resolveDispute($booking->fresh(), $admin, 'Cancelled after dispute.');

        $reversal = CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', 'reversal')
            ->first();

        $this->assertNotNull($reversal);
        $this->assertSame('-1000.00', (string) $reversal->commission_amount);
        $this->assertSame('-9000.00', (string) $reversal->worker_amount);
        $this->assertDatabaseCount('commission_transactions', 2);

        // Totals net to zero: history was not rewritten, it was reversed.
        $this->assertSame(0.0, (float) CommissionTransaction::sum('commission_amount'));

        // A second reversal attempt returns the existing one.
        $again = app(CommissionService::class)->reverseForBooking($booking->fresh(), $admin);
        $this->assertSame($reversal->id, $again->id);
        $this->assertDatabaseCount('commission_transactions', 2);
    }

    public function test_worker_earnings_and_platform_summary_match_the_ledger(): void
    {
        [$customer1, $worker1, $admin, $booking1] = $this->completedBookingWithAmount(10000, 10);
        $this->completedBookingWithAmount(5000, null);

        $service = app(CommissionService::class);
        $earnings = $service->workerEarnings($worker1);

        $this->assertSame(10000.0, $earnings['gross_amount']);
        $this->assertSame(1000.0, $earnings['commission_amount']);
        $this->assertSame(9000.0, $earnings['worker_amount']);
        $this->assertSame(1000.0, $earnings['commission_owed']);

        $summary = $service->platformSummary();
        $this->assertSame(15000.0, $summary['gross_amount']);
        $this->assertSame(1500.0, $summary['commission_amount']);
        $this->assertSame(2, $summary['completed_bookings_with_commission']);
    }
}
