<?php

namespace App\Enums;

/** Phase 7 — what a complaint is about. */
enum ComplaintCategory: string
{
    case ServiceQuality = 'service_quality';
    case Behaviour = 'behaviour';
    case NoShow = 'no_show';
    case Overcharging = 'overcharging';
    case Safety = 'safety';
    case Other = 'other';

    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
