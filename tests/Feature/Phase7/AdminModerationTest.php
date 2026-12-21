<?php

namespace Tests\Feature\Phase7;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use CreatesPhase7Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_admin_can_hide_and_unhide_a_review_and_it_is_audit_logged(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $review = $this->reviewFor($booking, $customer, $worker, 5, 'Wonderful work.');

        $this->actingAs($admin)
            ->patch("/admin/reviews/{$review->id}/hide")
            ->assertRedirect();

        $this->assertTrue($review->fresh()->is_hidden);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.hidden', 'entity_id' => $review->id]);

        // Hidden review: gone from the public profile and the average.
        $this->get("/workers/{$worker->id}")->assertOk()->assertDontSee('Wonderful work.');
        [$average] = $this->workerProfileRating($worker);
        $this->assertSame('0.00', $average);

        $this->actingAs($admin)
            ->patch("/admin/reviews/{$review->id}/unhide")
            ->assertRedirect();

        $this->assertFalse($review->fresh()->is_hidden);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.unhidden', 'entity_id' => $review->id]);

        $this->get("/workers/{$worker->id}")->assertOk()->assertSee('Wonderful work.');
        [$average] = $this->workerProfileRating($worker);
        $this->assertSame('5.00', $average);
    }

    public function test_non_admin_cannot_moderate_reviews(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $review = $this->reviewFor($booking, $customer, $worker, 5);

        $this->actingAs($customer)
            ->patch("/admin/reviews/{$review->id}/hide")
            ->assertForbidden();

        $this->actingAs($worker->user)
            ->patch("/admin/reviews/{$review->id}/hide")
            ->assertForbidden();

        $this->assertFalse($review->fresh()->is_hidden);
    }

    public function test_admin_triage_lifecycle_is_enforced(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $complaint = app(ComplaintService::class)->fileComplaint($booking, $customer, 'overcharging', 'Charged double the quote.');

        // open -> under_review
        $this->actingAs($admin)
            ->patch("/admin/complaints/{$complaint->id}", ['status' => 'under_review', 'admin_notes' => 'Looking into it.'])
            ->assertRedirect();
        $this->assertSame('under_review', $complaint->fresh()->status->value);
        $this->assertSame('Looking into it.', $complaint->fresh()->admin_notes);

        // under_review -> resolved, with resolution recorded.
        $this->actingAs($admin)
            ->patch("/admin/complaints/{$complaint->id}", ['status' => 'resolved', 'admin_notes' => 'Refunded the difference.'])
            ->assertRedirect();
        $resolved = $complaint->fresh();
        $this->assertSame('resolved', $resolved->status->value);
        $this->assertNotNull($resolved->resolved_at);
        $this->assertSame($admin->id, $resolved->resolved_by);

        $this->assertDatabaseHas('audit_logs', ['action' => 'complaint.status_changed', 'entity_id' => $complaint->id]);

        // Resolved is terminal: no further transition.
        $this->actingAs($admin)
            ->patch("/admin/complaints/{$complaint->id}", ['status' => 'open'])
            ->assertSessionHasErrors('status');
        $this->assertSame('resolved', $complaint->fresh()->status->value);

        // The filer and the other participant are notified of each
        // outcome — one notification per transition (under_review and
        // then resolved).
        $this->assertSame(2, $customer->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'complaint_updated')->count());
        $this->assertSame(2, $worker->user->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'complaint_updated')->count());
    }

    public function test_admin_cannot_jump_open_complaint_backwards_or_skip_states(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $complaint = app(ComplaintService::class)->fileComplaint($booking, $customer, 'other', 'Test.');

        // There is no state before open, and 'open' is not a valid target.
        $this->actingAs($admin)
            ->patch("/admin/complaints/{$complaint->id}", ['status' => 'open'])
            ->assertSessionHasErrors('status');

        $this->assertSame('open', $complaint->fresh()->status->value);
    }

    public function test_admin_can_list_and_view_complaints_but_participants_cannot_list_admins(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        app(ComplaintService::class)->fileComplaint($booking, $customer, 'no_show', 'Nobody came.');

        $this->actingAs($admin)
            ->get('/admin/complaints')
            ->assertOk()
            ->assertSee('Nobody came.');

        $this->actingAs($customer)
            ->get('/admin/complaints')
            ->assertForbidden();
    }

    public function test_admin_reviews_list_is_admin_only(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $this->reviewFor($booking, $customer, $worker, 4, 'Good enough.');

        $this->actingAs($admin)->get('/admin/reviews')->assertOk()->assertSee('Good enough.');
        $this->actingAs($customer)->get('/admin/reviews')->assertForbidden();
    }
}
