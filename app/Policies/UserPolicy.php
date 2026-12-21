<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Phase 9 — Admin user management is owner-only: only users with
     * the staff.manage permission (super_admin) may list, view,
     * suspend, reactivate, or change the role of any user. Admin
     * accounts are never created through the UI — the initial
     * super_admin is created via the existing CLI command.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('staff.manage');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('staff.manage');
    }

    public function suspend(User $user, User $target): bool
    {
        return $user->can('staff.manage');
    }

    public function reactivate(User $user, User $target): bool
    {
        return $user->can('staff.manage');
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->can('staff.manage');
    }
}
