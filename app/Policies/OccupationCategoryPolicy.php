<?php

namespace App\Policies;

use App\Models\OccupationCategory;
use App\Models\User;

class OccupationCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('occupations.manage');
    }

    public function view(User $user, OccupationCategory $category): bool
    {
        return $user->can('occupations.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('occupations.manage');
    }

    public function update(User $user, OccupationCategory $category): bool
    {
        return $user->can('occupations.manage');
    }

    public function delete(User $user, OccupationCategory $category): bool
    {
        return $user->can('occupations.manage');
    }
}
