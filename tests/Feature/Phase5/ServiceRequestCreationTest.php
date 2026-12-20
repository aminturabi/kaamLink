<?php

namespace Tests\Feature\Phase5;

use App\Models\CustomerProfile;
use App\Models\ServiceRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceRequestCreationTest extends TestCase
{
    use CreatesPhase5Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_customer_can_create_a_service_request(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer)->post('/requests', $this->requestPayload());

        $response->assertRedirect();
        $this->assertDatabaseCount('service_requests', 1);

        $request = ServiceRequest::first();
        $this->assertSame($customer->id, $request->customer_id);
        $this->assertSame('open', $request->status->value);
        $this->assertNotEmpty($request->request_number);
        $this->assertStringStartsWith('REQ-', $request->request_number);

        // A customer profile is created lazily on first request.
        $this->assertDatabaseHas('customer_profiles', ['user_id' => $customer->id]);
        $this->assertSame(1, CustomerProfile::where('user_id', $customer->id)->count());
    }

    public function test_customer_can_select_a_published_worker(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();

        $this->actingAs($customer)
            ->post('/requests', $this->requestPayload(['preferred_worker_profile_id' => $worker->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('service_requests', [
            'customer_id' => $customer->id,
            'preferred_worker_profile_id' => $worker->id,
        ]);
    }

    public function test_unapproved_worker_cannot_be_selected(): void
    {
        $customer = $this->customer();
        $draft = $this->draftWorker();

        $this->actingAs($customer)
            ->post('/requests', $this->requestPayload(['preferred_worker_profile_id' => $draft->id]))
            ->assertSessionHasErrors('preferred_worker_profile_id');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_inactive_occupation_or_location_is_rejected(): void
    {
        $customer = $this->customer();
        $this->electrician->update(['is_active' => false]);

        $this->actingAs($customer)
            ->post('/requests', $this->requestPayload())
            ->assertSessionHasErrors('occupation_id');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_past_preferred_date_is_rejected(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)
            ->post('/requests', $this->requestPayload(['preferred_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('preferred_date');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_attachments_are_stored_on_the_private_disk(): void
    {
        Storage::fake('local');
        $customer = $this->customer();

        $this->actingAs($customer)->post('/requests', array_merge(
            $this->requestPayload(),
            ['attachments' => [UploadedFile::fake()->image('switch.jpg')]]
        ))->assertRedirect();

        $request = ServiceRequest::first();
        $this->assertDatabaseCount('service_request_attachments', 1);
        $attachment = $request->attachments()->first();
        $this->assertSame('switch.jpg', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    public function test_non_image_attachment_is_rejected(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->post('/requests', array_merge(
            $this->requestPayload(),
            ['attachments' => [UploadedFile::fake()->create('notes.exe', 100, 'application/octet-stream')]]
        ))->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_guest_cannot_create_a_request(): void
    {
        $this->post('/requests', $this->requestPayload())->assertRedirect('/login');
    }
}
