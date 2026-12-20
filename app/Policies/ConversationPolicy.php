<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    /**
     * View: exactly the booking's customer and its currently assigned
     * worker, plus admins (moderation only — the controller audit-logs
     * admin views). A worker reassigned away is no longer the assigned
     * worker, so they lose access here.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->canBeViewedBy($user);
    }

    /** Send: participants only, and never on a cancelled/declined booking. */
    public function send(User $user, Conversation $conversation): bool
    {
        return $conversation->canSend($user);
    }
}
