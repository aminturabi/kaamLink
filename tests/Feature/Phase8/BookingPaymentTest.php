<?php

namespace Tests\Feature\Phase8;

use App\Enums\BookingStatus;
use App\Services\BookingService;
use App\Services\CommissionService;
use Tests\TestCase;

class BookingPaymentTest extends TestCase
{
    use CreatesPhase8Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_worker_records_cash_payment_for_completed_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/payments", ['amount' => 10000, 'reference' => 'CASH-1'])
            ->assertRedirect();

        $this->assertDatabaseHas('booking_payments', [
            'booking_id' => $booking->id,
            'amount' => 10000,
            'method' => 'cash',
            'reference' => 'CASH-1',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking_payment.recorded']);
    }

    public function test_payment_on_a_non_completed_booking_is_rejected(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        app(BookingService::class)->transitionBooking($booking, BookingStatus::Confirmed, $customer, 'Confirmed');
        app(BookingService::class)->transitionBooking($booking, BookingStatus::InProgress, $worker->user, 'Started');

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/payments", ['amount' => 5000])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('booking_payments', 0);
    }

    public function test_customer_cannot_record_a_payment(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/payments", ['amount' => 10000])
            ->assertForbidden();

        $this->assertDatabaseCount('booking_payments', 0);
    }

    public function test_admin_can_record_a_payment(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $this->actingAs($admin)
            ->post("/bookings/{$booking->id}/payments", ['amount' => 8000, 'notes' => 'Partial cash received.'])
            ->assertRedirect();

        $this->assertDatabaseHas('booking_payments', ['booking_id' => $booking->id, 'amount' => 8000]);
    }

    public function test_payment_amount_must_be_positive(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/payments", ['amount' => 0])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('booking_payments', 0);
    }

    public function test_payments_appear_in_the_booking_finance_view(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBookingWithAmount(10000, 10);

        app(CommissionService::class)->recordBookingPayment($booking->fresh(), $worker->user, 10000, 'CASH-1');

        $finance = app(CommissionService::class)->financeForBooking($booking->fresh(), $worker->user);
        $this->assertCount(1, $finance['payments']);
        $this->assertSame('10000.00', (string) $finance['payments'][0]['amount']);
    }
}
