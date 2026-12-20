<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        if ($request->isOwnedBy($user)) {
            return true;
        }

        if ($user->can('bookings.manage')) {
            return true;
        }

        // A worker may view a request that is incoming for them, or one
        // they are attached to via a booking / preferred selection.
        $profile = $user->workerProfile;
        if ($profile === null) {
            return false;
        }

        if ($request->preferred_worker_profile_id === $profile->id) {
            return true;
        }

        if ($request->bookings()
            ->where('worker_profile_id', $profile->id)
            ->exists()) {
            return true;
        }

        // Open matching request: occupation AND location match the
        // worker's active occupations and locations (same rule as
        // ServiceRequest::scopeIncomingForWorker).
        if ($request->status->value === 'open' && $request->preferred_worker_profile_id === null) {
            $hasOccupation = $profile->occupations()
                ->where('occupations.id', $request->occupation_id)
                ->wherePivot('is_active', true)
                ->exists();
            $hasLocation = $profile->locations()
                ->where('locations.id', $request->location_id)
                ->wherePivot('is_active', true)
                ->exists();

            return $hasOccupation && $hasLocation;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function cancel(User $user, ServiceRequest $request): bool
    {
        return $request->isOwnedBy($user);
    }

    public function downloadAttachment(User $user, ServiceRequest $request): bool
    {
        return $this->view($user, $request);
    }
}
