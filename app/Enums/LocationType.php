<?php

namespace App\Enums;

enum LocationType: string
{
    case Country = 'country';
    case Province = 'province';
    case Division = 'division';
    case District = 'district';
    case Tehsil = 'tehsil';
    case City = 'city';
    case Locality = 'locality';

    public function rank(): int
    {
        return match ($this) {
            self::Country => 1,
            self::Province => 2,
            self::Division => 3,
            self::District => 4,
            self::Tehsil => 5,
            self::City => 6,
            self::Locality => 7,
        };
    }

    public function canBeChildOf(?self $parent): bool
    {
        if ($parent === null) {
            return true;
        }

        // Allow flexible administrative structures while enforcing strictly downward hierarchy.
        return $this->rank() > $parent->rank();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
