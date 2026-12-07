<?php

namespace App\Policies;

use App\Models\Occupation;
use App\Models\User;

class OccupationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('occupations.manage');
    }

    public function view(User $user, Occupation $occupation): bool
    {
        return $user->can('occupations.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('occupations.manage');
    }

    public function update(User $user, Occupation $occupation): bool
    {
        return $user->can('occupations.manage');
    }

    public function delete(User $user, Occupation $occupation): bool
    {
        return $user->can('occupations.manage');
    }
}
