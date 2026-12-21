<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CommissionSettlement;
use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Notifications\KaamLinkNotification;

/**
 * Phase 6 — Communication & Notifications.
 *
 * Single place that decides WHO gets notified about WHAT. Every call
 * is made from inside BookingService / MessagingService transactions,
 * so a notification is stored exactly when the event it describes is
 * stored — a rolled-back status change never leaves a notification
 * behind, and a status change can never happen without its
 * notification.
 *
 * Privacy: payloads carry only booking/request numbers, statuses and
 * display names. Phone, email and exact address are never included.
 */
class NotificationService
{
    /** New service request: the selected worker, or every matching published worker. */
    public function notifyRequestCreated(ServiceRequest $request): void
    {
        $data = [
            'title_key' => 'notifications.request_created_title',
            'body_key' => 'notifications.request_created_body',
            'params' => [
                'request_number' => $request->request_number,
                'title' => $request->title,
            ],
            'target_type' => 'request',
            'target_id' => $request->id,
            'service_request_id' => $request->id,
            'request_number' => $request->request_number,
        ];

        if ($request->preferred_worker_profile_id !== null) {
            $worker = WorkerProfile::with('user')->find($request->preferred_worker_profile_id);
            $this->notifyUser($worker?->user, 'request_created', $data);

            return;
        }

        // No preferred worker: every published worker whose active
        // occupations AND active locations match the request. (The
        // pivot column is referenced by table name here: wherePivot()
        // does not work inside whereHas — it generates a bad query.)
        $workers = WorkerProfile::published()
            ->whereHas('occupations', fn ($q) => $q->where('occupations.id', $request->occupation_id)->where('worker_occupations.is_active', true))
            ->whereHas('locations', fn ($q) => $q->where('locations.id', $request->location_id)->where('worker_locations.is_active', true))
            ->with('user')
            ->get();

        foreach ($workers as $worker) {
            $this->notifyUser($worker->user, 'request_created', $data);
        }
    }

    /** A worker accepted an incoming request (to the customer). */
    public function notifyRequestAccepted(ServiceRequest $request, WorkerProfile $worker): void
    {
        $this->notifyUser($request->customer, 'request_accepted', [
            'title_key' => 'notifications.request_accepted_title',
            'body_key' => 'notifications.request_accepted_body',
            'params' => [
                'request_number' => $request->request_number,
                'worker_name' => $worker->display_name,
            ],
            'target_type' => 'request',
            'target_id' => $request->id,
            'service_request_id' => $request->id,
            'request_number' => $request->request_number,
        ]);
    }

    /** A worker declined an open request with no booking attached (to the customer). */
    public function notifyRequestDeclined(ServiceRequest $request, WorkerProfile $worker): void
    {
        $this->notifyUser($request->customer, 'request_declined', [
            'title_key' => 'notifications.request_declined_title',
            'body_key' => 'notifications.request_declined_body',
            'params' => [
                'request_number' => $request->request_number,
                'worker_name' => $worker->display_name,
            ],
            'target_type' => 'request',
            'target_id' => $request->id,
            'service_request_id' => $request->id,
            'request_number' => $request->request_number,
        ]);
    }

    /**
     * A booking changed status. The other participant is notified;
     * when an admin made the change, BOTH participants are notified
     * (admin cancel / dispute resolution affects both sides).
     * The actor is never notified about their own change.
     */
    public function notifyBookingStatusChanged(Booking $booking, string $from, string $to, User $actor): void
    {
        $data = [
            'title_key' => 'notifications.booking_status_changed_title',
            'body_key' => 'notifications.booking_status_changed_body',
            'params' => [
                'booking_number' => $booking->booking_number,
                'status' => $to,
            ],
            'target_type' => 'booking',
            'target_id' => $booking->id,
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'from_status' => $from,
            'status' => $to,
        ];

        $recipients = [];

        if ($actor->can('bookings.manage')) {
            $recipients[] = $booking->customer;
            $recipients[] = $booking->workerProfile?->user;
        } elseif ($booking->isOwnedBy($actor)) {
            $recipients[] = $booking->workerProfile?->user;
        } elseif ($booking->isWorker($actor)) {
            $recipients[] = $booking->customer;
        }

        foreach ($recipients as $recipient) {
            if ($recipient !== null && $recipient->id !== $actor->id) {
                $this->notifyUser($recipient, 'booking_status_changed', $data);
            }
        }
    }

    /**
     * Admin assigned (or reassigned) a worker. Customer and the new
     * worker are notified; on a reassign the previous worker is told
     * they were moved off the booking.
     */
    public function notifyWorkerAssigned(Booking $booking, ?WorkerProfile $previousWorker): void
    {
        $worker = $booking->workerProfile;

        $assigned = [
            'title_key' => 'notifications.worker_assigned_title',
            'body_key' => 'notifications.worker_assigned_body',
            'params' => [
                'booking_number' => $booking->booking_number,
                'worker_name' => $worker?->display_name,
            ],
            'target_type' => 'booking',
            'target_id' => $booking->id,
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
        ];

        $this->notifyUser($booking->customer, 'worker_assigned', $assigned);
        $this->notifyUser($worker?->user, 'worker_assigned', $assigned);

        if ($previousWorker !== null && $previousWorker->id !== $worker?->id) {
            $this->notifyUser($previousWorker->user, 'worker_reassigned_away', [
                'title_key' => 'notifications.worker_reassigned_away_title',
                'body_key' => 'notifications.worker_reassigned_away_body',
                'params' => ['booking_number' => $booking->booking_number],
                'target_type' => 'booking',
                'target_id' => $booking->id,
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
            ]);
        }
    }

    /**
     * Phase 7 — a customer reviewed a completed booking (to the worker).
     * The payload carries only the booking number and the rating — never
     * the reviewer's phone/email/address.
     */
    public function notifyReviewSubmitted(Review $review): void
    {
        $this->notifyUser($review->workerProfile?->user, 'review_submitted', [
            'title_key' => 'notifications.review_submitted_title',
            'body_key' => 'notifications.review_submitted_body',
            'params' => [
                'booking_number' => $review->booking?->booking_number,
                'rating' => $review->rating,
            ],
            'target_type' => 'booking',
            'target_id' => $review->booking_id,
            'booking_id' => $review->booking_id,
            'booking_number' => $review->booking?->booking_number,
        ]);
    }

    /**
     * Phase 7 — a complaint was filed. Every admin with
     * complaints.manage is notified, plus the other booking participant.
     */
    public function notifyComplaintFiled(Complaint $complaint): void
    {
        $data = [
            'title_key' => 'notifications.complaint_filed_title',
            'body_key' => 'notifications.complaint_filed_body',
            'params' => [
                'booking_number' => $complaint->booking?->booking_number,
                'category' => $complaint->category->value,
            ],
            'target_type' => 'complaint',
            'target_id' => $complaint->id,
            'complaint_id' => $complaint->id,
            'booking_id' => $complaint->booking_id,
            'booking_number' => $complaint->booking?->booking_number,
        ];

        foreach (User::permission('complaints.manage')->get() as $admin) {
            $this->notifyUser($admin, 'complaint_filed', $data);
        }

        $other = $complaint->otherParticipant($complaint->filer);
        $this->notifyUser($other, 'complaint_filed', $data);
    }

    /** Phase 7 — a complaint changed status (to the filer and the other participant). */
    public function notifyComplaintUpdated(Complaint $complaint): void
    {
        $data = [
            'title_key' => 'notifications.complaint_updated_title',
            'body_key' => 'notifications.complaint_updated_body',
            'params' => [
                'booking_number' => $complaint->booking?->booking_number,
                'status' => $complaint->status->value,
            ],
            'target_type' => 'complaint',
            'target_id' => $complaint->id,
            'complaint_id' => $complaint->id,
            'booking_id' => $complaint->booking_id,
            'booking_number' => $complaint->booking?->booking_number,
            'status' => $complaint->status->value,
        ];

        $this->notifyUser($complaint->filer, 'complaint_updated', $data);
        $this->notifyUser($complaint->otherParticipant($complaint->filer), 'complaint_updated', $data);
    }

    /** Phase 8 — a commission settlement was fully paid in cash (to the worker). */
    public function notifySettlementPaid(CommissionSettlement $settlement): void
    {
        $this->notifyUser($settlement->workerProfile?->user, 'settlement_paid', [
            'title_key' => 'notifications.settlement_paid_title',
            'body_key' => 'notifications.settlement_paid_body',
            'params' => [
                'settlement_number' => $settlement->settlement_number,
                'amount' => $settlement->total_amount,
            ],
            'target_type' => 'settlement',
            'target_id' => $settlement->id,
            'settlement_id' => $settlement->id,
            'settlement_number' => $settlement->settlement_number,
        ]);
    }

    /** A new message in a booking conversation (to the other participant). */    public function notifyMessageReceived(Conversation $conversation, Message $message): void
    {
        $other = $conversation->otherParticipant($message->sender);

        if ($other === null) {
            return;
        }

        $this->notifyUser($other, 'message_received', [
            'title_key' => 'notifications.message_received_title',
            'body_key' => 'notifications.message_received_body',
            'params' => [
                'booking_number' => $conversation->booking?->booking_number,
                'sender_name' => $message->sender?->name,
            ],
            'target_type' => 'booking',
            'target_id' => $conversation->booking_id,
            'booking_id' => $conversation->booking_id,
            'booking_number' => $conversation->booking?->booking_number,
        ]);
    }

    private function notifyUser(?User $user, string $kind, array $data): void
    {
        if ($user === null) {
            return;
        }

        $user->notify(new KaamLinkNotification($kind, $data));
    }
}
