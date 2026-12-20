<?php

namespace Tests\Feature\Phase5;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Services\BookingService;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBookingManagementTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_admin_can_list_requests_and_bookings(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $this->openRequest($customer);

        $this->actingAs($admin)
            ->get('/admin/requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Requests/Index')
                ->has('requests.data', 1)
            );

        $this->actingAs($admin)
            ->get('/admin/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Bookings/Index')
                ->has('bookings.data', 0)
            );
    }

    public function test_customer_cannot_open_admin_request_list(): void
    {
        $customer = $this->customer();
        $this->openRequest($customer);

        $this->actingAs($customer)->get('/admin/requests')->assertForbidden();
        $this->actingAs($customer)->get('/admin/bookings')->assertForbidden();
    }

    public function test_admin_can_assign_a_published_worker_to_an_open_request(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        $this->actingAs($admin)
            ->post("/admin/requests/{$request->id}/assign", ['worker_profile_id' => $worker->id])
            ->assertRedirect();

        $this->assertSame('assigned', $request->fresh()->status->value);
        $booking = Booking::first();
        $this->assertSame('pending', $booking->status->value);
        $this->assertSame($worker->id, $booking->worker_profile_id);
        $this->assertDatabaseHas('booking_assignments', [
            'booking_id' => $booking->id,
            'worker_profile_id' => $worker->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.assigned',
            'entity_type' => Booking::class,
            'entity_id' => $booking->id,
        ]);
    }

    public function test_admin_cannot_assign_an_unapproved_worker(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $draft = $this->draftWorker();
        $request = $this->openRequest($customer);

        $this->actingAs($admin)
            ->post("/admin/requests/{$request->id}/assign", ['worker_profile_id' => $draft->id])
            ->assertSessionHasErrors('worker_profile_id');

        $this->assertSame('open', $request->fresh()->status->value);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_can_reassign_a_pending_booking(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $first = $this->publishedElectricianInMardan();
        $second = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);
        $service = app(BookingService::class);
        $service->assignWorker($request, $first, $admin);
        $booking = Booking::firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/bookings/{$booking->id}/reassign", ['worker_profile_id' => $second->id])
            ->assertRedirect();

        $this->assertSame($second->id, $booking->fresh()->worker_profile_id);
        $this->assertSame('pending', $booking->fresh()->status->value);
        $this->assertSame(1, Booking::where('service_request_id', $request->id)->count());
        $this->assertDatabaseHas('booking_assignments', [
            'booking_id' => $booking->id,
            'worker_profile_id' => $first->id,
            'status' => 'reassigned',
        ]);
        $this->assertDatabaseHas('booking_assignments', [
            'booking_id' => $booking->id,
            'worker_profile_id' => $second->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_cannot_reassign_an_accepted_booking(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $first = $this->publishedElectricianInMardan();
        $second = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);
        $service = app(BookingService::class);
        $service->assignWorker($request, $first, $admin);
        $booking = Booking::firstOrFail();
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $first->user);

        $this->actingAs($admin)
            ->post("/admin/bookings/{$booking->id}/reassign", ['worker_profile_id' => $second->id])
            ->assertSessionHasErrors('status');

        $this->assertSame($first->id, $booking->fresh()->worker_profile_id);
    }

    public function test_admin_can_cancel_a_booking_and_it_is_audit_logged(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);
        app(BookingService::class)->assignWorker($request, $worker, $admin);
        $booking = Booking::firstOrFail();

        $this->actingAs($admin)
            ->patch("/admin/bookings/{$booking->id}/cancel", ['reason' => 'Worker reported unavailable'])
            ->assertRedirect();

        $this->assertSame('cancelled', $booking->fresh()->status->value);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.status_changed',
            'entity_type' => Booking::class,
            'entity_id' => $booking->id,
        ]);
        $this->assertTrue(AuditLog::where('action', 'booking.status_changed')->exists());
    }
}
