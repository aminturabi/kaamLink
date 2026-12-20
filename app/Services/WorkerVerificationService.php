<?php

namespace App\Services;

use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkerVerificationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function approve(User $actor, WorkerProfile $profile): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        return $this->transition($actor, $profile, 'worker.approved', function (WorkerProfile $p) use ($actor): void {
            $p->verification_status = WorkerVerificationStatus::Approved;
            $p->approved_at = now();
            $p->approved_by = $actor->id;
            $p->rejection_reason = null;
        });
    }

    public function reject(User $actor, WorkerProfile $profile, string $reason): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        return $this->transition($actor, $profile, 'worker.rejected', function (WorkerProfile $p) use ($reason): void {
            $p->verification_status = WorkerVerificationStatus::Rejected;
            $p->publication_status = WorkerPublicationStatus::Draft;
            $p->approved_at = null;
            $p->approved_by = null;
            $p->rejection_reason = $reason;
        });
    }

    public function suspend(User $actor, WorkerProfile $profile, ?string $notes = null): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        return $this->transition($actor, $profile, 'worker.suspended', function (WorkerProfile $p) use ($notes): void {
            $p->verification_status = WorkerVerificationStatus::Suspended;
            $p->publication_status = WorkerPublicationStatus::Unpublished;
            if ($notes !== null) {
                $p->review_notes = $notes;
            }
        });
    }

    public function reactivate(User $actor, WorkerProfile $profile): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        if ($profile->verification_status !== WorkerVerificationStatus::Suspended) {
            throw ValidationException::withMessages([
                'worker' => __('Only a suspended worker can be reactivated.'),
            ]);
        }

        // Reactivation returns the profile to review; it never auto-approves.
        return $this->transition($actor, $profile, 'worker.reactivated', function (WorkerProfile $p): void {
            $p->verification_status = WorkerVerificationStatus::PendingReview;
            $p->publication_status = WorkerPublicationStatus::Draft;
            $p->approved_at = null;
            $p->approved_by = null;
            $p->submitted_at = now();
        });
    }

    public function publish(User $actor, WorkerProfile $profile): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        if ($profile->verification_status !== WorkerVerificationStatus::Approved) {
            throw ValidationException::withMessages([
                'worker' => __('Only an approved worker profile can be published.'),
            ]);
        }

        return $this->transition($actor, $profile, 'worker.published', function (WorkerProfile $p): void {
            $p->publication_status = WorkerPublicationStatus::Published;
        });
    }

    public function unpublish(User $actor, WorkerProfile $profile): WorkerProfile
    {
        $this->assertNotSelf($actor, $profile);

        return $this->transition($actor, $profile, 'worker.unpublished', function (WorkerProfile $p): void {
            $p->publication_status = WorkerPublicationStatus::Unpublished;
        });
    }

    public function submitForReview(User $owner, WorkerProfile $profile): WorkerProfile
    {
        if ($owner->id !== $profile->user_id) {
            throw ValidationException::withMessages([
                'worker' => __('You can only submit your own profile for review.'),
            ]);
        }

        if ($profile->verification_status === WorkerVerificationStatus::Suspended) {
            throw ValidationException::withMessages([
                'worker' => __('A suspended profile cannot be submitted for review.'),
            ]);
        }

        return $this->transition($owner, $profile, 'worker.submitted_for_review', function (WorkerProfile $p): void {
            $p->verification_status = WorkerVerificationStatus::PendingReview;
            $p->publication_status = WorkerPublicationStatus::Draft;
            $p->rejection_reason = null;
            $p->submitted_at = now();
        });
    }

    private function assertNotSelf(User $actor, WorkerProfile $profile): void
    {
        if ($actor->id === $profile->user_id) {
            throw ValidationException::withMessages([
                'worker' => __('Workers cannot review their own profile.'),
            ]);
        }
    }

    private function transition(User $actor, WorkerProfile $profile, string $action, callable $mutate): WorkerProfile
    {
        $before = $profile->only(['verification_status', 'publication_status', 'approved_by', 'rejection_reason']);

        return DB::transaction(function () use ($actor, $profile, $action, $mutate, $before): WorkerProfile {
            $mutate($profile);
            $profile->save();

            $this->auditLogger->record(
                $actor,
                $action,
                WorkerProfile::class,
                $profile->id,
                is_array($before) ? $before : null,
                $profile->only(['verification_status', 'publication_status', 'approved_by', 'rejection_reason']),
            );

            return $profile;
        });
    }
}
