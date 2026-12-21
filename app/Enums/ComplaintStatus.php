<?php

namespace App\Enums;

/**
 * Phase 7 — Complaint lifecycle.
 *
 * Server-enforced in ComplaintService: open -> under_review -> resolved|rejected,
 * and open -> resolved|rejected directly. Resolved/rejected are terminal.
 * Filing a complaint never changes the booking status (a disputed booking
 * is the separate Phase 5 state).
 *
 * Note: PROJECT_SPECIFICATION.md names these states "investigating" and
 * "dismissed"; the Grand Master Prompt (Phase 7) names them "under_review"
 * and "rejected", which is what this enum uses.
 */
enum ComplaintStatus: string
{
    case Open = 'open';
    case UnderReview = 'under_review';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Resolved, self::Rejected], true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Open, self::UnderReview], true);
    }
}
