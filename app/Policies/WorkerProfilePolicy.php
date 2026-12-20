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

    public function update(User $user, WorkerProfile $workerProfile): bool
    {
        return $user->id === $workerProfile->user_id && $user->hasRole('worker');
    }

    public function approve(User $user, WorkerProfile $workerProfile): bool
    {
        return $user->can('workers.verify') && $user->id !== $workerProfile->user_id;
    }

    public function reject(User $user, WorkerProfile $workerProfile): bool
    {
        return $this->approve($user, $workerProfile);
    }

    public function suspend(User $user, WorkerProfile $workerProfile): bool
    {
        return $this->approve($user, $workerProfile);
    }

    public function publish(User $user, WorkerProfile $workerProfile): bool
    {
        return $this->approve($user, $workerProfile);
    }

    public function reviewDocuments(User $user, WorkerProfile $workerProfile): bool
    {
        return $this->approve($user, $workerProfile);
    }
}
