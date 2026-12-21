<?php

namespace Tests\Feature\Phase11;

use App\Models\ServiceRequestAttachment;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\Feature\Phase6\CreatesPhase6Data;
use Tests\TestCase;

/**
 * Phase 11 (F2): downloading a request attachment is narrower than
 * viewing the request. A worker who merely matches an open request
 * (occupation + location) may browse it, but must NOT download the
 * customer's photos — they can identify the customer's home.
 * Downloads are for the owner, admins, the customer's preferred
 * worker, and the worker attached to the request through a booking.
 */
class AttachmentDownloadPolicyTest extends TestCase
{
    use CreatesPhase6Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
        Storage::fake('local');
    }

    private function requestWithAttachment(): array
    {
        $customer = $this->customer();
        $request = $this->openRequest($customer);

        Storage::disk('local')->put('request-attachments/switch.jpg', 'fake-image');
        $attachment = ServiceRequestAttachment::create([
            'service_request_id' => $request->id,
            'file_path' => 'request-attachments/switch.jpg',
            'original_name' => 'switch.jpg',
            'mime_type' => 'image/jpeg',
            'size_kb' => 1,
            'uploaded_by' => $customer->id,
        ]);

        return [$customer, $request, $attachment];
    }

    private function downloadUrl($request, $attachment): string
    {
        return "/requests/{$request->id}/attachments/{$attachment->id}/download";
    }

    public function test_matching_worker_who_is_not_preferred_or_booked_cannot_download(): void
    {
        [$customer, $request, $attachment] = $this->requestWithAttachment();
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($worker->user)
            ->get($this->downloadUrl($request, $attachment))
            ->assertForbidden();
    }

    public function test_owner_can_download(): void
    {
        [$customer, $request, $attachment] = $this->requestWithAttachment();

        $this->actingAs($customer)
            ->get($this->downloadUrl($request, $attachment))
            ->assertOk();
    }

    public function test_preferred_worker_can_download(): void
    {
        [$customer, $request, $attachment] = $this->requestWithAttachment();
        $worker = $this->publishedElectricianInMardan();

        $request->forceFill(['preferred_worker_profile_id' => $worker->id])->save();

        $this->actingAs($worker->user)
            ->get($this->downloadUrl($request, $attachment))
            ->assertOk();
    }

    public function test_admin_can_download(): void
    {
        [$customer, $request, $attachment] = $this->requestWithAttachment();

        $this->actingAs($this->adminUser())
            ->get($this->downloadUrl($request, $attachment))
            ->assertOk();
    }

    public function test_worker_attached_through_a_booking_can_download(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $request = $booking->serviceRequest;

        Storage::disk('local')->put('request-attachments/switch.jpg', 'fake-image');
        $attachment = ServiceRequestAttachment::create([
            'service_request_id' => $request->id,
            'file_path' => 'request-attachments/switch.jpg',
            'original_name' => 'switch.jpg',
            'mime_type' => 'image/jpeg',
            'size_kb' => 1,
            'uploaded_by' => $customer->id,
        ]);

        $this->actingAs($worker->user)
            ->get($this->downloadUrl($request, $attachment))
            ->assertOk();
    }

    public function test_guest_cannot_download(): void
    {
        [$customer, $request, $attachment] = $this->requestWithAttachment();

        $this->get($this->downloadUrl($request, $attachment))->assertRedirect('/login');
    }
}
