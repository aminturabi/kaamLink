<?php

namespace App\Services;

use App\Enums\CommissionEntryType;
use App\Enums\CommissionRuleScope;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CommissionRule;
use App\Models\CommissionTransaction;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Single choke point for commission writes. Rules (server-enforced,
 * never trust the frontend):
 *  - The commission percentage is NEVER hardcoded: it lives only in
 *    the commission_rules table. No active rule is seeded — until
 *    Amin sets a percentage, no commission is computed at all.
 *  - Commission is computed from a booking's final_amount at the
 *    moment it completes, inside the same transaction as the status
 *    change, and the rate + amounts are snapshotted onto the ledger
 *    entry. A later rule change never rewrites history.
 *  - If final_amount is null (no amount was agreed/recorded) or no
 *    active rule applies, no commission entry is created.
 *  - One commission entry per booking, enforced by a unique DB
 *    constraint (booking_id, entry_type) as well as a service check:
 *    completing a booking twice can never create two records.
 *  - A completed booking later cancelled after a dispute does NOT
 *    rewrite history: a reversal entry with negative amounts is
 *    recorded instead.
 *
 * Direction of money (cash-first): the customer pays the worker in
 * cash, so the platform's commission is money the WORKER owes the
 * platform. Settlements collect that commission from the worker —
 * they are not payouts from the platform to the worker.
 *
 * The record/reverse methods below do NOT open their own transaction:
 * they are called from inside BookingService::transitionBooking's
 * transaction, so the ledger entry and the status change commit or
 * roll back together.
 */
class CommissionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * The rule that applies to a booking right now. Precedence (most
     * specific wins): category+location > category > location > global.
     * Within the same specificity the latest effective_from wins.
     * Returns null when no active rule applies (e.g. before Amin has
     * set any percentage).
     */
    public function activeRuleFor(Booking $booking, ?string $date = null): ?CommissionRule
    {
        $date ??= now()->toDateString();
        $categoryId = $booking->occupation?->category_id;
        $locationId = $booking->location_id;

        $candidates = CommissionRule::effectiveOn($date)->get();

        $scored = [];
        foreach ($candidates as $rule) {
            $score = match ($rule->scope) {
                CommissionRuleScope::CategoryLocation => ($rule->occupation_category_id !== null && $rule->occupation_category_id === $categoryId
                    && $rule->location_id !== null && $rule->location_id === $locationId) ? 4 : 0,
                CommissionRuleScope::Category => ($rule->occupation_category_id !== null && $rule->occupation_category_id === $categoryId) ? 3 : 0,
                CommissionRuleScope::Location => ($rule->location_id !== null && $rule->location_id === $locationId) ? 2 : 0,
                CommissionRuleScope::Global => 1,
            };

            if ($score > 0) {
                $scored[] = [$score, $rule];
            }
        }

        if ($scored === []) {
            return null;
        }

        usort($scored, function (array $a, array $b): int {
            [$scoreA, $ruleA] = $a;
            [$scoreB, $ruleB] = $b;

            if ($scoreA !== $scoreB) {
                return $scoreB <=> $scoreA;
            }

            $fromA = $ruleA->effective_from?->toDateString() ?? '';
            $fromB = $ruleB->effective_from?->toDateString() ?? '';

            if ($fromA !== $fromB) {
                return $fromB <=> $fromA;
            }

            return $ruleB->id <=> $ruleA->id;
        });

        return $scored[0][1];
    }

    /**
     * Record the commission split for a completed booking. Returns the
     * entry, or null when no entry applies (no worker, no final amount,
     * or no active rule). Idempotent: returns the existing entry when
     * one is already recorded for this booking.
     */
    public function recordForCompletedBooking(Booking $booking): ?CommissionTransaction
    {
        $locked = Booking::lockForUpdate()->findOrFail($booking->id);

        if ($locked->status->value !== 'completed') {
            return null;
        }

        if ($locked->worker_profile_id === null) {
            return null;
        }

        $gross = $locked->final_amount !== null ? (float) $locked->final_amount : null;

        if ($gross === null || $gross <= 0) {
            return null;
        }

        $existing = CommissionTransaction::where('booking_id', $locked->id)
            ->where('entry_type', CommissionEntryType::Commission)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $rule = $this->activeRuleFor($locked);

        if ($rule === null) {
            return null;
        }

        $rate = (float) $rule->percentage;
        $commission = round($gross * $rate / 100, 2);
        $workerAmount = round($gross - $commission, 2);

        $entry = CommissionTransaction::create([
            'booking_id' => $locked->id,
            'worker_profile_id' => $locked->worker_profile_id,
            'commission_rule_id' => $rule->id,
            'entry_type' => CommissionEntryType::Commission,
            'gross_amount' => $gross,
            'commission_rate' => $rate,
            'commission_amount' => $commission,
            'worker_amount' => $workerAmount,
            'settled_amount' => 0,
        ]);

        $this->auditLogger->record(
            null,
            'commission.recorded',
            CommissionTransaction::class,
            $entry->id,
            null,
            [
                'booking_number' => $locked->booking_number,
                'commission_rule_id' => $rule->id,
                'commission_rate' => $rate,
                'gross_amount' => $gross,
                'commission_amount' => $commission,
                'worker_amount' => $workerAmount,
            ]
        );

        return $entry;
    }

    /**
     * Reverse a recorded commission (a completed booking cancelled
     * after a dispute). Creates a negative reversal entry; the
     * original entry is never edited or deleted. Returns null when
     * there is nothing to reverse, or the existing reversal when one
     * was already recorded.
     */
    public function reverseForBooking(Booking $booking, User $actor): ?CommissionTransaction
    {
        $original = CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', CommissionEntryType::Commission)
            ->first();

        if ($original === null) {
            return null;
        }

        $existing = CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', CommissionEntryType::Reversal)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $reversal = CommissionTransaction::create([
            'booking_id' => $booking->id,
            'worker_profile_id' => $original->worker_profile_id,
            'commission_rule_id' => $original->commission_rule_id,
            'entry_type' => CommissionEntryType::Reversal,
            'gross_amount' => -((float) $original->gross_amount),
            'commission_rate' => $original->commission_rate,
            'commission_amount' => -((float) $original->commission_amount),
            'worker_amount' => -((float) $original->worker_amount),
            'settled_amount' => 0,
            'reverses_transaction_id' => $original->id,
            'notes' => 'Reversal: booking cancelled after completion (dispute resolved).',
        ]);

        $this->auditLogger->record(
            $actor,
            'commission.reversed',
            CommissionTransaction::class,
            $reversal->id,
            ['commission_amount' => $original->commission_amount],
            [
                'booking_number' => $booking->booking_number,
                'commission_amount' => $reversal->commission_amount,
                'reverses_transaction_id' => $original->id,
            ]
        );

        return $reversal;
    }

    /**
     * Record a cash payment received for a completed booking. The
     * assigned worker or an admin with bookings.manage may record it.
     */
    public function recordBookingPayment(Booking $booking, User $actor, float $amount, ?string $reference = null, ?string $notes = null): BookingPayment
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'The payment amount must be greater than zero.']);
        }

        $isWorker = $booking->isWorker($actor);
        $isAdmin = $actor->can('bookings.manage');

        if (! $isWorker && ! $isAdmin) {
            throw new AuthorizationException('Only the assigned worker or an administrator can record a payment for this booking.');
        }

        if ($booking->status->value !== 'completed') {
            throw ValidationException::withMessages([
                'booking' => 'Cash payments can only be recorded for completed bookings.',
            ]);
        }

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'method' => 'cash',
            'reference' => $reference,
            'notes' => $notes,
            'recorded_by' => $actor->id,
            'received_at' => now(),
        ]);

        $this->auditLogger->record($actor, 'booking_payment.recorded', BookingPayment::class, $payment->id, null, [
            'booking_number' => $booking->booking_number,
            'amount' => $amount,
        ]);

        return $payment;
    }

    /**
     * A worker's earnings from real ledger entries only (signed sums,
     * so reversals are already netted out). The customer never sees
     * this; a worker sees only their own.
     *
     * @return array<string, mixed>
     */
    public function workerEarnings(WorkerProfile $profile): array
    {
        $entries = CommissionTransaction::where('worker_profile_id', $profile->id)->get();

        $gross = $entries->sum(fn (CommissionTransaction $e) => (float) $e->gross_amount);
        $commission = $entries->sum(fn (CommissionTransaction $e) => (float) $e->commission_amount);
        $workerAmount = $entries->sum(fn (CommissionTransaction $e) => (float) $e->worker_amount);
        $owed = $entries->sum(fn (CommissionTransaction $e) => $e->outstandingAmount());
        $collected = $entries->where('entry_type', CommissionEntryType::Commission)
            ->sum(fn (CommissionTransaction $e) => (float) $e->settled_amount);

        return [
            'gross_amount' => round($gross, 2),
            'commission_amount' => round($commission, 2),
            'worker_amount' => round($workerAmount, 2),
            'commission_owed' => round($owed, 2),
            'commission_collected' => round($collected, 2),
            'entries_count' => $entries->count(),
            'unsettled_entries_count' => $entries->filter(fn (CommissionTransaction $e) => $e->outstandingAmount() > 0)->count(),
        ];
    }

    /**
     * Platform-wide financial summary from real ledger entries only.
     * Empty states (all zeros) when nothing is completed yet.
     *
     * @return array<string, mixed>
     */
    public function platformSummary(): array
    {
        $entries = CommissionTransaction::all();

        $gross = $entries->sum(fn (CommissionTransaction $e) => (float) $e->gross_amount);
        $commission = $entries->sum(fn (CommissionTransaction $e) => (float) $e->commission_amount);
        $workerAmount = $entries->sum(fn (CommissionTransaction $e) => (float) $e->worker_amount);
        $owed = $entries->sum(fn (CommissionTransaction $e) => $e->outstandingAmount());
        $collected = $entries->where('entry_type', CommissionEntryType::Commission)
            ->sum(fn (CommissionTransaction $e) => (float) $e->settled_amount);

        return [
            'gross_amount' => round($gross, 2),
            'commission_amount' => round($commission, 2),
            'worker_amount' => round($workerAmount, 2),
            'commission_owed' => round($owed, 2),
            'commission_collected' => round($collected, 2),
            'entries_count' => $entries->count(),
            'completed_bookings_with_commission' => $entries->where('entry_type', CommissionEntryType::Commission)->count(),
        ];
    }

    /**
     * Financial detail for one booking, viewer-scoped. The customer
     * sees only the cash payments on their own booking — never the
     * commission split. The assigned worker and admins see the split
     * and the payments.
     *
     * @return array<string, mixed>|null
     */
    public function financeForBooking(Booking $booking, User $viewer): ?array
    {
        $isCustomer = $booking->isOwnedBy($viewer);
        $isWorker = $booking->isWorker($viewer);
        $isAdmin = $viewer->can('bookings.manage');

        if (! $isCustomer && ! $isWorker && ! $isAdmin) {
            return null;
        }

        $payments = $booking->payments()->with('recorder:id,name')->latest('received_at')->get()
            ->map(fn (BookingPayment $p) => $p->toArrayFor())->values()->all();

        if ($isCustomer) {
            return ['payments' => $payments];
        }

        $entry = CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', CommissionEntryType::Commission)
            ->first();

        $reversal = CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', CommissionEntryType::Reversal)
            ->first();

        return [
            'commission' => $entry?->toArrayFor(),
            'reversal' => $reversal?->toArrayFor(),
            'payments' => $payments,
        ];
    }

    /** Create or update a commission rule. Only super_admin may do this. */
    public function saveRule(User $admin, array $data, ?CommissionRule $rule = null): CommissionRule
    {
        if (! $admin->hasRole('super_admin')) {
            throw new AuthorizationException('Only the owner (super_admin) can set commission rules.');
        }

        if (! $admin->can('commissions.manage')) {
            throw new AuthorizationException('You do not have permission to manage commission rules.');
        }

        $percentage = (float) ($data['percentage'] ?? 0);

        if ($percentage < 0 || $percentage > 100) {
            throw ValidationException::withMessages(['percentage' => 'The commission percentage must be between 0 and 100.']);
        }

        $scope = CommissionRuleScope::from($data['scope'] ?? CommissionRuleScope::Global->value);

        if ($scope === CommissionRuleScope::Category || $scope === CommissionRuleScope::CategoryLocation) {
            if (empty($data['occupation_category_id'])) {
                throw ValidationException::withMessages(['occupation_category_id' => 'A category is required for this rule scope.']);
            }
        }

        if ($scope === CommissionRuleScope::Location || $scope === CommissionRuleScope::CategoryLocation) {
            if (empty($data['location_id'])) {
                throw ValidationException::withMessages(['location_id' => 'A location is required for this rule scope.']);
            }
        }

        $attributes = [
            'name' => $data['name'],
            'scope' => $scope,
            'occupation_category_id' => in_array($scope, [CommissionRuleScope::Category, CommissionRuleScope::CategoryLocation], true)
                ? (int) $data['occupation_category_id'] : null,
            'location_id' => in_array($scope, [CommissionRuleScope::Location, CommissionRuleScope::CategoryLocation], true)
                ? (int) $data['location_id'] : null,
            'percentage' => $percentage,
            'effective_from' => $data['effective_from'] ?? null,
            'effective_to' => $data['effective_to'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => $admin->id,
        ];

        return DB::transaction(function () use ($admin, $attributes, $rule): CommissionRule {
            if ($rule !== null) {
                $before = ['percentage' => $rule->percentage, 'is_active' => $rule->is_active, 'scope' => $rule->scope->value];
                $rule->update($attributes);

                $this->auditLogger->record($admin, 'commission_rule.updated', CommissionRule::class, $rule->id, $before, [
                    'percentage' => $attributes['percentage'],
                    'is_active' => $attributes['is_active'],
                    'scope' => $attributes['scope']->value,
                ]);

                return $rule->fresh();
            }

            $created = CommissionRule::create($attributes);

            $this->auditLogger->record($admin, 'commission_rule.created', CommissionRule::class, $created->id, null, [
                'percentage' => $attributes['percentage'],
                'scope' => $attributes['scope']->value,
            ]);

            return $created;
        });
    }
}
