<?php

namespace App\Enums;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Scope of a commission rule. Precedence when several active rules
 * could apply to a booking (most specific wins):
 *   category_location > category > location > global.
 */
enum CommissionRuleScope: string
{
    case Global = 'global';
    case Category = 'category';
    case Location = 'location';
    case CategoryLocation = 'category_location';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
