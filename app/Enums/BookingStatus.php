<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Declined, self::Completed, self::Cancelled, self::Disputed], true);
    }

    /** Statuses in which a booking still counts as "active" for the one-active-booking-per-request guard. */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Accepted, self::Confirmed, self::InProgress], true);
    }
}
