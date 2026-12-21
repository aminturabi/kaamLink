<?php

namespace App\Services;

use App\Enums\CommissionEntryType;
use App\Enums\SettlementStatus;
use App\Models\CommissionSettlement;
use App\Models\CommissionSettlementPayment;
use App\Models\CommissionTransaction;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A settlement groups the commission a worker owes the platform
 * (cash-first: the worker collects cash from the customer, so the
 * platform's cut is settled by the worker — this is NOT a payout
 * from the platform to the worker). Cash receipts against a
 * settlement are recorded one row at a time (partial or full), with
 * the collecting admin and a reference on every receipt.
 *
 * Receipt allocation: each receipt is applied to the settlement's
 * items in creation order (oldest first), and both the item's and
 * the ledger entry's settled_amount move with it. A transaction can
 * only sit in one open settlement at a time, so the same commission
 * is never collected twice.
 */
class SettlementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Group a worker's unpaid commission entries into a settlement.
     * Only entries with an outstanding balance, belonging to this
     * worker, and not already in another open settlement, may be used.
     *
     * @param  list<int>  $transactionIds
     */
    public function createSettlement(WorkerProfile $worker, User $admin, array $transactionIds, ?string $reference = null, ?string $notes = null): CommissionSettlement
    {
        $this->ensureCanRecord($admin);

        if ($transactionIds === []) {
            throw ValidationException::withMessages(['transactions' => 'Select at least one unpaid commission entry.']);
        }

        return DB::transaction(function () use ($worker, $admin, $transactionIds, $reference, $notes): CommissionSettlement {
            $entries = CommissionTransaction::whereIn('id', $transactionIds)
                ->where('worker_profile_id', $worker->id)
                ->where('entry_type', CommissionEntryType::Commission)
                ->lockForUpdate()
                ->get();

            if ($entries->count() !== count(array_unique($transactionIds))) {
                throw ValidationException::withMessages(['transactions' => 'One or more selected entries do not belong to this worker.']);
            }

            $total = 0.0;
            foreach ($entries as $entry) {
                if ($entry->outstandingAmount() <= 0) {
                    throw ValidationException::withMessages(['transactions' => 'One or more selected entries have no outstanding balance.']);
                }

                // Already in another open settlement? Then it is being
                // collected there — the same commission is never
                // collected twice.
                $alreadyGrouped = $entry->id && DB::table('commission_settlement_items')
                    ->join('commission_settlements', 'commission_settlements.id', '=', 'commission_settlement_items.settlement_id')
                    ->where('commission_settlement_items.commission_transaction_id', $entry->id)
                    ->whereIn('commission_settlements.status', [SettlementStatus::Pending->value, SettlementStatus::PartiallyPaid->value])
                    ->exists();

                if ($alreadyGrouped) {
                    throw ValidationException::withMessages(['transactions' => 'One or more selected entries are already in an open settlement.']);
                }

                $total += $entry->outstandingAmount();
            }

            if ($total <= 0) {
                throw ValidationException::withMessages(['transactions' => 'The selected entries have nothing outstanding to settle.']);
            }

            $settlement = CommissionSettlement::create([
                'worker_profile_id' => $worker->id,
                'status' => SettlementStatus::Pending,
                'total_amount' => round($total, 2),
                'paid_amount' => 0,
                'collected_by' => $admin->id,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            foreach ($entries as $entry) {
                $settlement->items()->create([
                    'commission_transaction_id' => $entry->id,
                    'amount_applied' => round($entry->outstandingAmount(), 2),
                    'settled_amount' => 0,
                ]);
            }

            $this->auditLogger->record($admin, 'settlement.created', CommissionSettlement::class, $settlement->id, null, [
                'settlement_number' => $settlement->settlement_number,
                'worker_profile_id' => $worker->id,
                'total_amount' => $settlement->total_amount,
                'entries_count' => $entries->count(),
            ]);

            return $settlement->fresh();
        });
    }

    /**
     * Record one cash receipt against a settlement (partial or full).
     * The receipt is allocated to items oldest-first, and the
     * settlement moves to partially_paid, or to paid when the full
     * amount is collected (which notifies the worker).
     */
    public function recordPayment(CommissionSettlement $settlement, User $admin, float $amount, ?string $reference = null, ?string $notes = null): CommissionSettlementPayment
    {
        $this->ensureCanRecord($admin);

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'The receipt amount must be greater than zero.']);
        }

        return DB::transaction(function () use ($settlement, $admin, $amount, $reference, $notes): CommissionSettlementPayment {
            $locked = CommissionSettlement::whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === SettlementStatus::Paid) {
                throw ValidationException::withMessages(['settlement' => 'This settlement is already fully paid.']);
            }

            $remaining = $locked->remainingAmount();

            if ($amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'The receipt cannot exceed the remaining amount of '.$remaining.'.']);
            }

            $payment = $locked->payments()->create([
                'amount' => $amount,
                'reference' => $reference,
                'notes' => $notes,
                'collected_by' => $admin->id,
                'received_at' => now(),
            ]);

            // Allocate oldest-first across the settlement's items.
            $toAllocate = $amount;
            $items = $locked->items()->orderBy('id')->lockForUpdate()->get();

            foreach ($items as $item) {
                if ($toAllocate <= 0) {
                    break;
                }

                $itemRemaining = (float) $item->amount_applied - (float) $item->settled_amount;

                if ($itemRemaining <= 0) {
                    continue;
                }

                $applied = min($itemRemaining, $toAllocate);
                $item->increment('settled_amount', $applied);

                $transaction = CommissionTransaction::whereKey($item->commission_transaction_id)->lockForUpdate()->first();

                if ($transaction !== null) {
                    $transaction->increment('settled_amount', $applied);
                }

                $toAllocate = round($toAllocate - $applied, 2);
            }

            $paid = round((float) $locked->paid_amount + $amount, 2);
            $updates = [
                'paid_amount' => $paid,
                'collected_by' => $admin->id,
            ];

            if ($paid >= (float) $locked->total_amount) {
                $updates['status'] = SettlementStatus::Paid;
                $updates['paid_at'] = now();
            } elseif ($paid > 0) {
                $updates['status'] = SettlementStatus::PartiallyPaid;
            }

            $locked->update($updates);

            $this->auditLogger->record($admin, 'settlement.payment_recorded', CommissionSettlement::class, $locked->id, null, [
                'settlement_number' => $locked->settlement_number,
                'amount' => $amount,
                'paid_amount' => $paid,
                'status' => $updates['status']->value ?? $locked->status->value,
            ]);

            $fresh = $locked->fresh();

            if ($fresh->status === SettlementStatus::Paid) {
                $this->notifications->notifySettlementPaid($fresh);
            }

            return $payment;
        });
    }

    private function ensureCanRecord(User $admin): void
    {
        if (! $admin->can('settlements.record')) {
            throw new AuthorizationException('You do not have permission to record settlements.');
        }
    }
}
