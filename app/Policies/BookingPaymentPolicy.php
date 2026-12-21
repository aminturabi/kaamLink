<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A cash payment for a booking may be recorded by the assigned
 * worker (who collected the cash) or an admin with bookings.manage.
 * The customer never records a payment — they are the one paying.
 */
class BookingPaymentPolicy
{
    public function create(User $user, Booking $booking): bool
    {
        return $booking->isWorker($user) || $user->can('bookings.manage');
    }
}
