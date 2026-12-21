<?php

namespace App\Enums;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A commission settlement collects, in cash, the commission a worker
 * owes the platform (the worker collects cash from the customer, so
 * the platform's cut is settled by the worker, not paid out by the
 * platform). Partial cash receipts move a settlement to
 * partially_paid; it is paid only when the full amount is collected.
 */
enum SettlementStatus: string
{
    case Pending = 'pending';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
