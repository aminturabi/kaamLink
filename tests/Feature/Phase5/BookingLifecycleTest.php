<?php

namespace Tests\Feature\Phase5;

use App\Models\Booking;
use App\Services\BookingService;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    private function pendingBooking(): array
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->assignWorker($request, $worker, $admin);

        return [$customer, $worker, $admin, Booking::firstOrFail()];
    }

    public function test_full_happy_path_pending_to_completed(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $worker->user, 'Accepted');
        $this->assertSame('accepted', $booking->fresh()->status->value);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::Confirmed, $customer, 'Confirmed');
        $this->assertSame('confirmed', $booking->fresh()->status->value);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::InProgress, $worker->user, 'Started');
        $this->assertSame('in_progress', $booking->fresh()->status->value);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::Completed, $worker->user, 'Done');
        $completed = $booking->fresh();
        $this->assertSame('completed', $completed->status->value);
        $this->assertNotNull($completed->completed_at);

        $this->assertDatabaseCount('booking_status_histories', 5); // pending + 4 transitions
    }

    public function test_pending_cannot_jump_to_completed(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        $this->actingAs($worker->user)
            ->patch("/worker/bookings/{$booking->id}/complete")
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    public function test_completed_booking_cannot_go_back_to_in_progress(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $worker->user);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Confirmed, $customer);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::InProgress, $worker->user);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Completed, $worker->user);

        $this->actingAs($worker->user)
            ->patch("/worker/bookings/{$booking->id}/start")
            ->assertSessionHasErrors('status');

        $this->assertSame('completed', $booking->fresh()->status->value);
    }

    public function test_worker_cannot_accept_a_booking_assigned_to_someone_else(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $otherWorker = $this->publishedElectricianInMardan();

        $this->actingAs($otherWorker->user)
            ->patch("/worker/bookings/{$booking->id}/accept")
            ->assertForbidden();

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    public function test_customer_cannot_accept_their_own_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        // Customer hitting the worker accept route is not a participant worker.
        $this->actingAs($customer)
            ->patch("/worker/bookings/{$booking->id}/accept")
            ->assertForbidden();

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    public function test_customer_can_cancel_an_accepted_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $service = app(BookingService::class);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $worker->user);

        $this->actingAs($customer)
            ->patch("/bookings/{$booking->id}/cancel", ['reason' => 'Changed my mind'])
            ->assertRedirect();

        $cancelled = $booking->fresh();
        $this->assertSame('cancelled', $cancelled->status->value);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame('Changed my mind', $cancelled->cancellation_reason);
    }

    public function test_cancelled_booking_is_terminal(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $service = app(BookingService::class);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Cancelled, $customer);

        $this->actingAs($worker->user)
            ->patch("/worker/bookings/{$booking->id}/accept")
            ->assertSessionHasErrors('status');

        $this->assertSame('cancelled', $booking->fresh()->status->value);
    }

    public function test_duplicate_active_booking_from_one_request_is_prevented(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $first = $this->publishedElectricianInMardan();
        $second = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);
        $service = app(BookingService::class);

        $service->assignWorker($request, $first, $admin);
        $this->assertSame('assigned', $request->fresh()->status->value);

        // Second assignment while a pending booking is active reassigns
        // the same booking instead of creating a second one.
        $service->assignWorker($request, $second, $admin);
        $this->assertSame(1, Booking::where('service_request_id', $request->id)->count());
        $this->assertSame($second->id, Booking::first()->worker_profile_id);

        // And a direct worker accept on the assigned request is rejected.
        $this->actingAs($second->user)
            ->post("/worker/requests/{$request->id}/accept")
            ->assertSessionHasErrors('status');
        $this->assertSame(1, Booking::where('service_request_id', $request->id)->count());
    }

    public function test_completed_booking_can_be_disputed_and_admin_can_resolve_it(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $worker->user);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Confirmed, $customer);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::InProgress, $worker->user);
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Completed, $worker->user);

        $this->actingAs($customer)
            ->patch("/bookings/{$booking->id}/dispute", ['reason' => 'Work is not finished properly'])
            ->assertRedirect();
        $this->assertSame('disputed', $booking->fresh()->status->value);

        // A disputed booking cannot move back to in_progress.
        $this->actingAs($worker->user)
            ->patch("/worker/bookings/{$booking->id}/start")
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->patch("/admin/bookings/{$booking->id}/resolve-dispute", ['note' => 'Refunded offline, booking closed'])
            ->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status->value);
    }

    public function test_customer_cannot_confirm_completion_of_a_pending_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        $this->actingAs($customer)
            ->patch("/bookings/{$booking->id}/confirm-completed")
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $booking->fresh()->status->value);
    }
}
