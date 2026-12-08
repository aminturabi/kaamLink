<?php

namespace Tests\Feature\Phase3;

use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkerApprovalWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('workers.verify');

        return $admin;
    }

    public function test_admin_can_approve_then_publish_a_worker_and_it_is_audited(): void
    {
        $admin = $this->admin();
        $profile = WorkerProfile::factory()->create();

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/approve")
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame(WorkerVerificationStatus::Approved, $profile->verification_status);
        $this->assertSame($admin->id, $profile->approved_by);
        $this->assertNotNull($profile->approved_at);

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/publish")
            ->assertRedirect();

        $this->assertSame(WorkerPublicationStatus::Published, $profile->fresh()->publication_status);
        $this->assertTrue(AuditLog::where('action', 'worker.approved')->where('entity_id', $profile->id)->exists());
        $this->assertTrue(AuditLog::where('action', 'worker.published')->where('entity_id', $profile->id)->exists());
    }

    public function test_unapproved_worker_cannot_be_published(): void
    {
        $admin = $this->admin();
        $profile = WorkerProfile::factory()->create();

        $this->actingAs($admin)
            ->from("/admin/workers/{$profile->id}")
            ->patch("/admin/workers/{$profile->id}/publish")
            ->assertSessionHasErrors('worker');

        $this->assertSame(WorkerPublicationStatus::Draft, $profile->fresh()->publication_status);
    }

    public function test_rejection_requires_and_stores_a_reason(): void
    {
        $admin = $this->admin();
        $profile = WorkerProfile::factory()->create();

        $this->actingAs($admin)
            ->from("/admin/workers/{$profile->id}")
            ->patch("/admin/workers/{$profile->id}/reject", [])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/reject", ['reason' => 'Documents are not readable.'])
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame(WorkerVerificationStatus::Rejected, $profile->verification_status);
        $this->assertSame('Documents are not readable.', $profile->rejection_reason);
    }

    public function test_suspend_unpublishes_and_reactivate_returns_to_review(): void
    {
        $admin = $this->admin();
        $profile = WorkerProfile::factory()->published()->create();

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/suspend", ['notes' => 'Complaint investigation.'])
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame(WorkerVerificationStatus::Suspended, $profile->verification_status);
        $this->assertSame(WorkerPublicationStatus::Unpublished, $profile->publication_status);

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/reactivate")
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame(WorkerVerificationStatus::PendingReview, $profile->verification_status);
        $this->assertSame(WorkerPublicationStatus::Draft, $profile->publication_status);
    }

    public function test_worker_with_verify_permission_cannot_approve_their_own_profile(): void
    {
        $workerUser = User::factory()->create();
        $workerUser->assignRole('worker');
        $workerUser->givePermissionTo('workers.verify');
        $profile = WorkerProfile::factory()->create(['user_id' => $workerUser->id]);

        $this->actingAs($workerUser)
            ->patch("/admin/workers/{$profile->id}/approve")
            ->assertStatus(403);

        $this->assertSame(WorkerVerificationStatus::PendingReview, $profile->fresh()->verification_status);
    }

    public function test_customer_cannot_access_worker_review_actions(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $profile = WorkerProfile::factory()->create();

        $this->actingAs($customer)->get("/admin/workers/{$profile->id}")->assertStatus(403);
        $this->actingAs($customer)->patch("/admin/workers/{$profile->id}/approve")->assertStatus(403);
    }
}
