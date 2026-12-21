<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    /** Admin list: admins with complaints.manage. */
    public function viewAny(User $user): bool
    {
        return $user->can('complaints.manage');
    }

    /** File: a booking participant (customer or assigned worker). */
    public function create(User $user, Complaint $complaint): bool
    {
        return $complaint->booking !== null && $complaint->booking->isParticipant($user);
    }

    /**
     * View: the filer, the other booking participant, or an admin with
     * complaints.manage. Complaints are never public.
     */
    public function view(User $user, Complaint $complaint): bool
    {
        if ($user->can('complaints.manage')) {
            return true;
        }

        if ($complaint->isFiledBy($user)) {
            return true;
        }

        $booking = $complaint->booking;

        return $booking !== null && ($booking->isOwnedBy($user) || $booking->isWorker($user));
    }

    /** Manage (triage/resolve/reject): admins with complaints.manage. */
    public function manage(User $user, Complaint $complaint): bool
    {
        return $user->can('complaints.manage');
    }
}
