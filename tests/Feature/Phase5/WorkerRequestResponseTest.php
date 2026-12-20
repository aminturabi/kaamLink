<?php

namespace Tests\Feature\Phase5;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\ServiceRequest;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkerRequestResponseTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_matching_worker_sees_the_request_in_incoming_list(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($worker->user)
            ->get('/worker/requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Worker/Requests/Index')
                ->has('requests.data', 1)
                ->where('requests.data.0.id', $request->id)
                // Browsing worker: no exact address, no customer contact.
                ->where('requests.data.0.address_summary', null)
                ->where('requests.data.0.customer', null)
            );
    }

    public function test_non_matching_worker_does_not_see_the_request(): void
    {
        $customer = $this->customer();
        $this->openRequest($customer, [
            'occupation_id' => $this->plumber->id,
            'location_id' => $this->peshawar->id,
        ]);
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($worker->user)
            ->get('/worker/requests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Worker/Requests/Index')
                ->has('requests.data', 0)
            );
    }

    public function test_worker_accept_converts_request_to_accepted_booking(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);
        $worker = $this->publishedElectricianInMardan();

        $response = $this->actingAs($worker->user)->post("/worker/requests/{$request->id}/accept");
        $response->assertRedirect();

        $this->assertSame('converted', $request->fresh()->status->value);

        $booking = Booking::first();
        $this->assertNotNull($booking);
        $this->assertSame('accepted', $booking->status->value);
        $this->assertSame($request->id, $booking->service_request_id);
        $this->assertSame($worker->id, $booking->worker_profile_id);
        $this->assertSame($customer->id, $booking->customer_id);
        $this->assertNotEmpty($booking->booking_number);
        $this->assertStringStartsWith('BKG-', $booking->booking_number);
        $this->assertNotNull($booking->scheduled_at);

        $this->assertDatabaseHas('booking_assignments', [
            'booking_id' => $booking->id,
            'worker_profile_id' => $worker->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'to_status' => 'accepted',
        ]);
    }

    public function test_worker_decline_keeps_request_open_and_records_assignment(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($worker->user)
            ->post("/worker/requests/{$request->id}/decline", ['note' => 'Too far this week'])
            ->assertRedirect();

        $this->assertSame('open', $request->fresh()->status->value);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseHas('booking_assignments', [
            'service_request_id' => $request->id,
            'worker_profile_id' => $worker->id,
            'status' => 'declined',
        ]);
    }

    public function test_worker_cannot_accept_request_selected_for_another_worker(): void
    {
        $customer = $this->customer();
        $first = $this->publishedElectricianInMardan();
        $second = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer, ['preferred_worker_profile_id' => $first->id]);

        $this->actingAs($second->user)->post("/worker/requests/{$request->id}/accept")->assertForbidden();
        $this->assertSame('open', $request->fresh()->status->value);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_accepting_a_converted_request_fails(): void
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($worker->user)->post("/worker/requests/{$request->id}/accept")->assertRedirect();
        $this->actingAs($worker->user)
            ->post("/worker/requests/{$request->id}/accept")
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_worker_can_decline_an_admin_assigned_pending_booking_and_request_reopens(): void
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

        $this->actingAs($worker->user)
            ->patch("/worker/bookings/{$booking->id}/decline", ['note' => 'Not available'])
            ->assertRedirect();

        $this->assertSame('declined', $booking->fresh()->status->value);
        $this->assertSame('open', $request->fresh()->status->value);
        $this->assertDatabaseHas('booking_assignments', [
            'booking_id' => $booking->id,
            'status' => 'declined',
        ]);
    }
}
