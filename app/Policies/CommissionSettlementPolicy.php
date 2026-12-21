<?php

namespace App\Policies;

use App\Models\CommissionSettlement;
use App\Models\User;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Settlements are collected by admins with settlements.record
 * (super_admin + admin_staff). A worker may view only their own
 * settlements, never another worker's.
 */
class CommissionSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settlements.record') || $user->can('commissions.manage');
    }

    public function view(User $user, CommissionSettlement $settlement): bool
    {
        if ($user->can('settlements.record') || $user->can('commissions.manage')) {
            return true;
        }

        return $settlement->workerProfile !== null
            && $settlement->workerProfile->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('settlements.record');
    }

    public function recordPayment(User $user, CommissionSettlement $settlement): bool
    {
        return $user->can('settlements.record');
    }
}
