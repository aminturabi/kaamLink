<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkerProfile;

class WorkerProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('workers.verify');
    }

    public function view(User $user, WorkerProfile $workerProfile): bool
    {
        return $user->can('workers.verify') || $user->id === $workerProfile->user_id;
    }

    public function approve(User $user, WorkerProfile $workerProfile): bool
    {
        return $user->can('workers.verify') && $user->id !== $workerProfile->user_id;
    }
}
