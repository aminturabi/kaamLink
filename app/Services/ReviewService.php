<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 7 — Reviews & Ratings.
 *
 * Single choke point for review writes. Rules (server-enforced, never
 * trust the frontend):
 *  - Only the booking's own customer can review, and only after the
 *    booking is completed.
 *  - One review per booking (service check + unique DB constraint).
 *  - Rating must be 1–5; comment is optional.
 *  - A review cannot be edited after submission (no edit path exists).
 *  - The reviewed worker may reply once; the reply cannot be edited.
 *  - Admins can hide/unhide (moderation) but never edit review text or
 *    rating, and there is no delete path.
 *  - The worker's stored average_rating and total_completed_jobs are
 *    recomputed from real data on every review write and moderation
 *    change: average over visible (not hidden) reviews only, completed
 *    jobs counted from completed bookings.
 */
class ReviewService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function submitReview(Booking $booking, User $customer, int $rating, ?string $comment): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages(['rating' => 'Rating must be between 1 and 5.']);
        }

        return DB::transaction(function () use ($booking, $customer, $rating, $comment): Review {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);

            if (! $locked->isOwnedBy($customer)) {
                throw new AuthorizationException('Only the customer of a booking can review it.');
            }

            if ($locked->status->value !== 'completed') {
                throw ValidationException::withMessages([
                    'booking' => 'A review can only be left after the booking is completed.',
                ]);
            }

            if ($locked->worker_profile_id === null) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking has no assigned worker to review.',
                ]);
            }

            if (Review::where('booking_id', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking already has a review.',
                ]);
            }

            $review = Review::create([
                'booking_id' => $locked->id,
                'customer_id' => $customer->id,
                'worker_profile_id' => $locked->worker_profile_id,
                'rating' => $rating,
                'comment' => $comment,
            ]);

            $this->refreshWorkerRating($locked->workerProfile);

            $this->auditLogger->record($customer, 'review.submitted', Review::class, $review->id, null, [
                'booking_number' => $locked->booking_number,
                'rating' => $rating,
            ]);

            $this->notifications->notifyReviewSubmitted($review);

            return $review;
        });
    }

    public function replyToReview(Review $review, User $workerUser, string $reply): Review
    {
        if ($review->workerProfile === null || $review->workerProfile->user_id !== $workerUser->id) {
            throw new AuthorizationException('Only the reviewed worker can reply to a review.');
        }

        if ($review->worker_reply !== null) {
            throw ValidationException::withMessages([
                'reply' => 'This review already has a worker reply.',
            ]);
        }

        $review->update([
            'worker_reply' => $reply,
            'worker_reply_at' => now(),
        ]);

        $this->auditLogger->record($workerUser, 'review.replied', Review::class, $review->id);

        return $review->fresh();
    }

    public function hideReview(Review $review, User $admin): Review
    {
        if (! $admin->can('reviews.moderate')) {
            throw new AuthorizationException('Only an admin can moderate reviews.');
        }

        return DB::transaction(function () use ($review, $admin): Review {
            $review->update(['is_hidden' => true]);
            $this->refreshWorkerRating($review->workerProfile);

            $this->auditLogger->record($admin, 'review.hidden', Review::class, $review->id, null, [
                'booking_number' => $review->booking?->booking_number,
            ]);

            return $review->fresh();
        });
    }

    public function unhideReview(Review $review, User $admin): Review
    {
        if (! $admin->can('reviews.moderate')) {
            throw new AuthorizationException('Only an admin can moderate reviews.');
        }

        return DB::transaction(function () use ($review, $admin): Review {
            $review->update(['is_hidden' => false]);
            $this->refreshWorkerRating($review->workerProfile);

            $this->auditLogger->record($admin, 'review.unhidden', Review::class, $review->id, null, [
                'booking_number' => $review->booking?->booking_number,
            ]);

            return $review->fresh();
        });
    }

    /** Recompute a worker's stored aggregates from real data only. */
    public function refreshWorkerRating(?WorkerProfile $profile): void
    {
        if ($profile === null) {
            return;
        }

        $average = Review::where('worker_profile_id', $profile->id)
            ->where('is_hidden', false)
            ->avg('rating');

        $completedJobs = Booking::where('worker_profile_id', $profile->id)
            ->where('status', 'completed')
            ->count();

        $profile->update([
            'average_rating' => $average !== null ? round((float) $average, 2) : 0,
            'total_completed_jobs' => $completedJobs,
        ]);
    }
}
