<?php

namespace App\Policies;

use App\Models\CommissionRule;
use App\Models\User;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Commission rules are owner-only: only super_admin (who also holds
 * commissions.manage) may list, create, or change them. Admin staff
 * collect settlements but never set the rate.
 */
class CommissionRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('commissions.manage');
    }

    public function view(User $user, CommissionRule $rule): bool
    {
        return $user->can('commissions.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('commissions.manage') && $user->hasRole('super_admin');
    }

    public function update(User $user, CommissionRule $rule): bool
    {
        return $user->can('commissions.manage') && $user->hasRole('super_admin');
    }
}
