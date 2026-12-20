<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 6 — Communication & Notifications.
 *
 * In-app messaging for a booking: one conversation per booking,
 * participants exactly the booking's customer and assigned worker.
 * No messaging before a booking exists, none on a cancelled/declined
 * booking. Admins never send messages — they view for moderation
 * only (ConversationController::moderate, audit-logged).
 *
 * Message bodies are never written to audit logs or notifications.
 */
class MessagingService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Send a text message inside a booking's conversation.
     *
     * @throws AuthorizationException  when the sender is not a participant
     * @throws ValidationException     when the booking is cancelled/declined
     */
    public function sendMessage(Booking $booking, User $sender, string $body): Message
    {
        $body = trim($body);

        if ($body === '' || mb_strlen($body) > 2000) {
            throw ValidationException::withMessages([
                'body' => 'A message must be between 1 and 2000 characters.',
            ]);
        }

        return DB::transaction(function () use ($booking, $sender, $body): Message {
            $conversation = Conversation::forBooking($booking);

            if (! $conversation->isParticipant($sender)) {
                throw new AuthorizationException('Only the customer and the assigned worker can message in this booking.');
            }

            if (! $conversation->canSend($sender)) {
                throw ValidationException::withMessages([
                    'body' => 'Messages cannot be sent on a cancelled or declined booking.',
                ]);
            }

            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            $this->notifications->notifyMessageReceived($conversation->fresh(), $message);

            return $message;
        });
    }

    /**
     * Mark every message from the OTHER participant as read for the
     * viewer. Admin moderation views never mark messages read — the
     * admin is not a participant.
     */
    public function markReadFor(Conversation $conversation, User $viewer): void
    {
        if (! $conversation->isParticipant($viewer)) {
            return;
        }

        $conversation->messages()
            ->where('sender_id', '!=', $viewer->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
