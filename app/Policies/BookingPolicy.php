<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->isParticipant($user);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $booking->isParticipant($user);
    }

    public function manage(User $user, Booking $booking): bool
    {
        return $user->can('bookings.manage');
    }
}
