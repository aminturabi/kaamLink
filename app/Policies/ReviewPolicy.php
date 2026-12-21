<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    /** Admin list: admins with the reviews.moderate permission. */
    public function viewAny(User $user): bool
    {
        return $user->can('reviews.moderate');
    }

    /** Submit: only the booking's own customer. Booking-completed and one-per-booking are enforced in ReviewService. */
    public function create(User $user, Review $review): bool
    {
        return $review->customer_id === $user->id;
    }

    /** Reply: only the worker whose work was reviewed. */
    public function reply(User $user, Review $review): bool
    {
        return $review->workerProfile !== null && $review->workerProfile->user_id === $user->id;
    }

    /** Moderate (hide/unhide): admins with the reviews.moderate permission. */
    public function moderate(User $user, Review $review): bool
    {
        return $user->can('reviews.moderate');
    }
}
