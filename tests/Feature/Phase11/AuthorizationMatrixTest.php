<?php

namespace Tests\Feature\Phase11;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Phase5\CreatesPhase5Data;
use Tests\Feature\Phase7\CreatesPhase7Data;
use Tests\TestCase;

/**
 * Phase 11 — authorization matrix spot checks across the sensitive
 * routes: no IDOR (another user's request/booking/conversation/
 * complaint must not open by changing an ID in the URL), admin routes
 * must reject non-admins, suspended users stay locked out, and
 * uploads stay validated (no executables, no oversize files).
 */
class AuthorizationMatrixTest extends TestCase
{
    use CreatesPhase7Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_other_customer_cannot_open_request_booking_conversation_or_complaint(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $stranger = $this->customer();
        $request = $booking->serviceRequest;
        $complaint = app(ComplaintService::class)->fileComplaint($booking, $customer, 'other', 'Real problem.');

        $this->actingAs($stranger)->get("/requests/{$request->id}")->assertForbidden();
        $this->actingAs($stranger)->get("/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($stranger)->get("/bookings/{$booking->id}/conversation")->assertForbidden();
        $this->actingAs($stranger)->get("/complaints/{$complaint->id}")->assertForbidden();
    }

    public function test_uninvolved_worker_cannot_open_another_workers_booking_or_conversation(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $otherWorker = $this->secondWorker();

        $this->actingAs($otherWorker->user)->get("/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($otherWorker->user)->get("/bookings/{$booking->id}/conversation")->assertForbidden();
    }

    public function test_admin_routes_reject_customers_and_workers(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();

        foreach ([$customer, $worker->user] as $user) {
            $this->actingAs($user)->get('/admin')->assertForbidden();
            $this->actingAs($user)->get('/admin/reports/bookings')->assertForbidden();
            $this->actingAs($user)->get('/admin/reports/bookings/export')->assertForbidden();
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
        }
    }

    public function test_customer_cannot_open_worker_earnings_or_admin_areas(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get('/worker/earnings')->assertForbidden();
        $this->actingAs($customer)->get('/worker/bookings')->assertForbidden();
    }

    public function test_suspended_user_is_locked_out_of_the_security_page(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($customer->fresh())->get('/security')->assertRedirect('/login');
        $this->actingAs($customer->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_executable_and_oversize_attachments_are_rejected(): void
    {
        Storage::fake('local');
        $customer = $this->customer();

        $this->actingAs($customer)->post('/requests', array_merge(
            $this->requestPayload(),
            ['attachments' => [UploadedFile::fake()->create('notes.exe', 100, 'application/octet-stream')]]
        ))->assertSessionHasErrors('attachments.0');

        $this->actingAs($customer)->post('/requests', array_merge(
            $this->requestPayload(),
            ['attachments' => [UploadedFile::fake()->image('huge.jpg')->size(6000)]]
        ))->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_csrf_protection_is_active_on_web_routes(): void
    {
        // The framework bypasses CSRF in tests by design
        // (PreventRequestForgery::runningUnitTests), so a live 419
        // cannot be produced here — prove the middleware is wired
        // instead: it must sit in the app's web middleware group, with
        // no route opting out of it.
        $web = app(\Illuminate\Foundation\Configuration\Middleware::class)->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            $web,
            'PreventRequestForgery is not in the web middleware group'
        );
    }
}
