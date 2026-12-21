<?php

namespace Tests\Feature\Phase7;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\BookingService;
use App\Services\ReviewService;
use Tests\Feature\Phase6\CreatesPhase6Data;

/**
 * Phase 7 helpers. Builds on the Phase 6 data trait: a published
 * electrician in Mardan, a customer, an admin, and bookings driven
 * through BookingService to completed (or any other status).
 */
trait CreatesPhase7Data
{
    use CreatesPhase6Data;

    /** A booking driven all the way to completed, ready to be reviewed. */
    protected function completedBooking(): array
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking, BookingStatus::Confirmed, $customer, 'Confirmed');
        $service->transitionBooking($booking, BookingStatus::InProgress, $worker->user, 'Started');
        $service->transitionBooking($booking, BookingStatus::Completed, $worker->user, 'Done');

        return [$customer, $worker, $admin, $booking->fresh()];
    }

    protected function reviewFor(Booking $booking, User $customer, WorkerProfile $worker, int $rating = 5, ?string $comment = 'Great work'): Review
    {
        return app(ReviewService::class)->submitReview($booking, $customer, $rating, $comment);
    }

    protected function workerProfileRating(WorkerProfile $worker): array
    {
        $fresh = $worker->fresh();

        return [(string) $fresh->average_rating, (int) $fresh->total_completed_jobs];
    }
}
