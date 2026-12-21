<?php

namespace Tests\Feature\Phase7;

use App\Models\Complaint;
use App\Services\ComplaintService;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use CreatesPhase7Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_customer_can_file_a_complaint_and_booking_status_is_unchanged(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/complaints", [
                'category' => 'service_quality',
                'description' => 'The switch still trips.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('complaints', 1);
        $complaint = Complaint::firstOrFail();
        $this->assertSame('open', $complaint->status->value);
        $this->assertSame('service_quality', $complaint->category->value);

        // Filing a complaint does NOT change the booking status.
        $this->assertSame('completed', $booking->fresh()->status->value);
    }

    public function test_worker_can_file_a_complaint(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/complaints", [
                'category' => 'other',
                'description' => 'The customer refused to pay the agreed amount.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('complaints', 1);
        $this->assertSame($worker->user->id, Complaint::firstOrFail()->filed_by);
    }

    public function test_non_participant_cannot_file_or_view_a_complaint(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $stranger = $this->customer();

        $this->actingAs($stranger)
            ->post("/bookings/{$booking->id}/complaints", [
                'category' => 'other',
                'description' => 'Not my booking.',
            ])
            ->assertForbidden();

        $complaint = app(ComplaintService::class)->fileComplaint($booking, $customer, 'other', 'Real problem.');

        $this->actingAs($stranger)
            ->get("/complaints/{$complaint->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_one_active_complaint_per_filer_per_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        app(ComplaintService::class)->fileComplaint($booking, $customer, 'other', 'First problem.');

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/complaints", [
                'category' => 'other',
                'description' => 'Second problem while the first is open.',
            ])
            ->assertSessionHasErrors('complaint');

        $this->assertDatabaseCount('complaints', 1);
    }

    public function test_filing_notifies_admins_and_the_other_participant(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/complaints", [
                'category' => 'safety',
                'description' => 'Live wires left exposed.',
            ])
            ->assertRedirect();

        // The admin (super_admin, has complaints.manage) is notified.
        $this->assertSame(1, $admin->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'complaint_filed')->count());

        // The other participant (the worker) is notified too.
        $this->assertSame(1, $worker->user->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'complaint_filed')->count());

        // The filer is not notified about their own complaint.
        $this->assertSame(0, $customer->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'complaint_filed')->count());
    }

    public function test_complaint_is_never_on_the_public_profile(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        app(ComplaintService::class)->fileComplaint($booking, $customer, 'behaviour', 'Rude behaviour during the visit.');

        $this->get("/workers/{$worker->id}")
            ->assertOk()
            ->assertDontSee('Rude behaviour during the visit.');
    }

    public function test_customer_cannot_resolve_their_own_complaint(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $complaint = app(ComplaintService::class)->fileComplaint($booking, $customer, 'other', 'Please fix this.');

        $this->actingAs($customer)
            ->patch("/admin/complaints/{$complaint->id}", ['status' => 'resolved'])
            ->assertForbidden();

        $this->assertSame('open', $complaint->fresh()->status->value);
    }
}
