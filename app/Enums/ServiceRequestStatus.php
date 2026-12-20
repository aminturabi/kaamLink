<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case Converted = 'converted';
    case Cancelled = 'cancelled';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
