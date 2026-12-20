<?php

namespace Tests\Feature\Phase5;

use App\Models\Booking;
use App\Models\ServiceRequest;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingPrivacyTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    private function acceptedBooking(): array
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer, ['address_summary' => 'House 12, Street 3, Mardan']);
        $service = app(BookingService::class);
        $service->assignWorker($request, $worker, $admin);
        $booking = Booking::firstOrFail();
        $service->transitionBooking($booking, \App\Enums\BookingStatus::Accepted, $worker->user);

        return [$customer, $worker, $admin, $request, $booking];
    }

    public function test_pending_booking_hides_customer_phone_from_worker(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);
        app(BookingService::class)->assignWorker($request, $worker, $admin);
        $booking = Booking::firstOrFail();

        $this->actingAs($worker->user)
            ->get("/worker/bookings/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.customer.phone', null)
                ->where('booking.customer.email', null)
                ->where('booking.worker.phone', $worker->user->phone)
                ->where('booking.service_request.address_summary', null)
            );
    }

    public function test_accepted_booking_reveals_contact_to_both_parties(): void
    {
        [$customer, $worker, $admin, $request, $booking] = $this->acceptedBooking();

        $this->actingAs($worker->user)
            ->get("/worker/bookings/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.customer.phone', $customer->phone)
                ->where('booking.service_request.address_summary', 'House 12, Street 3, Mardan')
            );

        $this->actingAs($customer)
            ->get("/bookings/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.worker.phone', $worker->user->phone)
                ->where('booking.service_request.address_summary', 'House 12, Street 3, Mardan')
            );
    }

    public function test_unrelated_customer_cannot_view_another_users_booking(): void
    {
        [$customer, $worker, $admin, $request, $booking] = $this->acceptedBooking();
        $other = $this->customer();

        $this->actingAs($other)->get("/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($other)->get("/worker/bookings/{$booking->id}")->assertForbidden();
    }

    public function test_private_address_never_leaks_in_public_worker_directory(): void
    {
        [$customer, $worker, $admin, $request, $booking] = $this->acceptedBooking();

        $response = $this->get('/workers');
        $response->assertOk();
        $response->assertDontSee('House 12, Street 3, Mardan');
        $response->assertDontSee($customer->phone);
    }

    public function test_attachment_download_is_forbidden_for_non_participants(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $other = $this->customer();

        $this->actingAs($customer)->post('/requests', array_merge(
            $this->requestPayload(),
            ['attachments' => [UploadedFile::fake()->image('switch.jpg')]]
        ))->assertRedirect();

        $request = ServiceRequest::firstOrFail();
        $attachment = $request->attachments()->firstOrFail();

        $this->actingAs($other)
            ->get("/requests/{$request->id}/attachments/{$attachment->id}/download")
            ->assertForbidden();

        $this->actingAs($customer)
            ->get("/requests/{$request->id}/attachments/{$attachment->id}/download")
            ->assertOk();
    }

    public function test_admin_with_private_contact_permission_sees_phone_and_it_is_audit_logged(): void
    {
        [$customer, $worker, $admin, $request, $booking] = $this->acceptedBooking();

        $this->actingAs($admin)
            ->get("/admin/bookings/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.customer.phone', $customer->phone)
                ->where('booking.worker.phone', $worker->user->phone)
            );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.view_private_contact',
            'entity_type' => Booking::class,
            'entity_id' => $booking->id,
        ]);
    }
}
