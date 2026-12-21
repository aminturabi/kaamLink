<?php

namespace App\Policies;

use App\Models\CommissionTransaction;
use App\Models\User;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * A ledger entry is visible to the worker it belongs to and to
 * admins with commissions.manage. The customer never sees the
 * commission split.
 */
class CommissionTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('commissions.manage');
    }

    public function view(User $user, CommissionTransaction $transaction): bool
    {
        if ($user->can('commissions.manage')) {
            return true;
        }

        return $transaction->workerProfile !== null
            && $transaction->workerProfile->user_id === $user->id;
    }
}
