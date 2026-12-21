<?php

namespace App\Enums;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A ledger entry is either the commission recorded when a booking
 * completes, or a reversal that undoes it (a completed booking that
 * is later cancelled after a dispute). Reversal amounts are stored
 * negative so totals always reflect the true position. History is
 * never rewritten — a reversal is a new entry, not an edit.
 */
enum CommissionEntryType: string
{
    case Commission = 'commission';
    case Reversal = 'reversal';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
