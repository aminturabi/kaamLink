<?php

namespace App\Services;

use App\Enums\BookingAssignmentStatus;
use App\Enums\BookingStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\CustomerProfile;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Phase 5 — Service Requests & Bookings.
 *
 * Booking lifecycle (server-enforced, never trust the frontend):
 *   pending     -> accepted | declined | cancelled
 *   accepted    -> confirmed | cancelled
 *   confirmed   -> in_progress | cancelled
 *   in_progress -> completed | cancelled | disputed
 *   completed   -> disputed            (terminal otherwise)
 *   cancelled   -> (terminal)
 *   declined    -> (terminal)
 *   disputed    -> cancelled           (admin review only)
 *
 * Matching model (documented): a worker sees incoming requests that are
 * directly selected for them, or open requests with no preferred worker
 * whose occupation AND location match the worker's active occupations and
 * locations (see ServiceRequest::scopeIncomingForWorker).
 *
 * One active booking per request: enforced here inside a transaction with
 * a row lock on the service request. MySQL has no partial unique index,
 * so this is a service-level guard (see PROJECT_PROGRESS.md known issues).
 *
 * No commission, no payments, no reviews in this phase.
 * Phase 6 adds database notifications (NotificationService) and
 * in-app booking messaging (MessagingService): every status change
 * notifies the other participant (both, when an admin acts), and
 * every request/assignment event notifies its intended recipient.
 * Phase 8 adds commission: completing a booking records the
 * commission split from final_amount (when an amount was supplied
 * and an active rule exists), and cancelling a disputed booking
 * that was already completed records a reversal entry.
 */
class BookingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly CommissionService $commissions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $files
     */
    public function createRequest(User $customer, array $data, array $files = []): ServiceRequest
    {
        $preferredWorker = null;

        if (! empty($data['preferred_worker_profile_id'])) {
            $preferredWorker = WorkerProfile::published()->find((int) $data['preferred_worker_profile_id']);

            if ($preferredWorker === null) {
                throw ValidationException::withMessages([
                    'preferred_worker_profile_id' => __('validation.exists', ['attribute' => 'selected worker']),
                ]);
            }
        }

        return DB::transaction(function () use ($customer, $data, $files, $preferredWorker): ServiceRequest {
            CustomerProfile::firstOrCreate(
                ['user_id' => $customer->id],
                ['default_location_id' => $data['location_id'] ?? null]
            );

            $request = ServiceRequest::create([
                'customer_id' => $customer->id,
                'occupation_id' => $data['occupation_id'],
                'location_id' => $data['location_id'],
                'preferred_worker_profile_id' => $preferredWorker?->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'address_summary' => $data['address_summary'] ?? null,
                'preferred_date' => $data['preferred_date'] ?? null,
                'preferred_time_slot' => $data['preferred_time_slot'] ?? null,
                'status' => ServiceRequestStatus::Open,
            ]);

            foreach ($files as $file) {
                $path = $file->store("service-requests/{$request->id}", 'local');
                $request->attachments()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
                    'size_kb' => (int) ceil($file->getSize() / 1024),
                    'uploaded_by' => $customer->id,
                ]);
            }

            $this->auditLogger->record(
                $customer,
                'service_request.created',
                ServiceRequest::class,
                $request->id,
                null,
                ['request_number' => $request->request_number, 'occupation_id' => $request->occupation_id, 'status' => 'open']
            );

            // Phase 6: the selected worker, or every matching published
            // worker, is notified in the database (no SMS / email).
            $this->notifications->notifyRequestCreated($request->fresh());

            return $request;
        });
    }

    public function cancelRequest(ServiceRequest $request, User $user, ?string $reason = null): ServiceRequest
    {
        if (! $request->isOwnedBy($user)) {
            throw new AuthorizationException('Only the customer who created this request can cancel it.');
        }

        if (! in_array($request->status, [ServiceRequestStatus::Open, ServiceRequestStatus::Assigned], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only an open or assigned request can be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($request, $user, $reason): ServiceRequest {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $before = ['status' => $locked->status->value];

            // A pending booking attached to the request is cancelled with it.
            $booking = $locked->activeBooking();
            if ($booking !== null && $booking->status === BookingStatus::Pending) {
                $this->transitionBooking($booking, BookingStatus::Cancelled, $user, 'Request cancelled by customer.', $reason);
                $locked->assignments()
                    ->where('booking_id', $booking->id)
                    ->where('status', BookingAssignmentStatus::Pending)
                    ->update(['status' => BookingAssignmentStatus::Declined, 'notes' => 'Request cancelled by customer.']);
            }

            $locked->update(['status' => ServiceRequestStatus::Cancelled]);

            $this->auditLogger->record(
                $user,
                'service_request.cancelled',
                ServiceRequest::class,
                $locked->id,
                $before,
                ['status' => 'cancelled']
            );

            return $locked->fresh();
        });
    }

    /**
     * Worker accepts an incoming request. Converts it to a booking in
     * `accepted` state (the worker has already accepted) and marks the
     * request `converted`. One active booking per request is enforced by
     * the row lock + active-booking check inside the transaction.
     */
    public function acceptRequest(ServiceRequest $request, WorkerProfile $worker, User $actor): Booking
    {
        $this->ensurePublishedWorker($worker);

        return DB::transaction(function () use ($request, $worker, $actor): Booking {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ServiceRequestStatus::Open) {
                throw ValidationException::withMessages([
                    'status' => 'This request is no longer open.',
                ]);
            }

            if ($locked->preferred_worker_profile_id !== null && $locked->preferred_worker_profile_id !== $worker->id) {
                throw new AuthorizationException('This request was sent to a different worker.');
            }

            if ($locked->activeBooking() !== null) {
                throw ValidationException::withMessages([
                    'status' => 'This request already has an active booking.',
                ]);
            }

            $booking = Booking::create([
                'service_request_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'worker_profile_id' => $worker->id,
                'occupation_id' => $locked->occupation_id,
                'location_id' => $locked->location_id,
                'scheduled_at' => $this->scheduledAtFrom($locked),
                'status' => BookingStatus::Accepted,
            ]);

            $booking->statusHistories()->create([
                'from_status' => null,
                'to_status' => BookingStatus::Accepted->value,
                'changed_by' => $actor->id,
                'note' => 'Worker accepted the service request.',
            ]);

            BookingAssignment::create([
                'booking_id' => $booking->id,
                'service_request_id' => $locked->id,
                'worker_profile_id' => $worker->id,
                'assigned_by' => $locked->customer_id,
                'status' => BookingAssignmentStatus::Accepted,
                'responded_at' => now(),
            ]);

            $locked->update(['status' => ServiceRequestStatus::Converted]);

            $this->auditLogger->record(
                $actor,
                'booking.created_from_request',
                Booking::class,
                $booking->id,
                null,
                ['booking_number' => $booking->booking_number, 'request_number' => $locked->request_number, 'status' => 'accepted']
            );

            // Phase 6: the customer is told their request was accepted.
            $this->notifications->notifyRequestAccepted($locked->fresh(), $worker);

            return $booking;
        });
    }

    /**
     * Worker declines an incoming request. The request is NOT deleted and
     * stays open so the customer or admin can assign another worker. The
     * decline is recorded as a booking_assignment (declined); if a pending
     * booking existed for this worker it is declined and the request
     * returns to `open`.
     */
    public function declineRequest(ServiceRequest $request, WorkerProfile $worker, User $actor, ?string $note = null): ServiceRequest
    {
        return DB::transaction(function () use ($request, $worker, $actor, $note): ServiceRequest {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ServiceRequestStatus::Open, ServiceRequestStatus::Assigned], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This request can no longer be declined.',
                ]);
            }

            if ($locked->preferred_worker_profile_id !== null && $locked->preferred_worker_profile_id !== $worker->id) {
                throw new AuthorizationException('This request was sent to a different worker.');
            }

            $booking = $locked->activeBooking();

            if ($booking !== null && $booking->status === BookingStatus::Pending && $booking->worker_profile_id === $worker->id) {
                $this->transitionBooking($booking, BookingStatus::Declined, $actor, $note ?? 'Worker declined the assignment.');
                $locked->assignments()
                    ->where('booking_id', $booking->id)
                    ->where('worker_profile_id', $worker->id)
                    ->update([
                        'status' => BookingAssignmentStatus::Declined,
                        'responded_at' => now(),
                        'notes' => $note,
                    ]);
                $locked->update(['status' => ServiceRequestStatus::Open]);
            } else {
                BookingAssignment::updateOrCreate(
                    [
                        'booking_id' => null,
                        'service_request_id' => $locked->id,
                        'worker_profile_id' => $worker->id,
                    ],
                    [
                        'assigned_by' => $locked->customer_id,
                        'status' => BookingAssignmentStatus::Declined,
                        'responded_at' => now(),
                        'notes' => $note,
                    ]
                );

                // Phase 6: the customer is told their request was
                // declined. (When a pending booking was declined above,
                // transitionBooking already notified the customer, so
                // this runs only for the open-request path.)
                $this->notifications->notifyRequestDeclined($locked->fresh(), $worker);
            }

            $this->auditLogger->record(
                $actor,
                'service_request.declined',
                ServiceRequest::class,
                $locked->id,
                ['status' => $locked->status->value],
                ['status' => $locked->fresh()->status->value]
            );

            return $locked->fresh();
        });
    }

    /**
     * Admin assigns (or reassigns) a verified + published worker to a
     * request. Creates a pending booking when there is none; reassigns the
     * pending booking when one exists. Bookings that are already accepted
     * or further along cannot be reassigned — cancel them first.
     */
    public function assignWorker(ServiceRequest $request, WorkerProfile $worker, User $admin): Booking
    {
        $this->ensurePublishedWorker($worker);

        if (! $admin->can('bookings.manage')) {
            throw new AuthorizationException('You do not have permission to assign workers.');
        }

        return DB::transaction(function () use ($request, $worker, $admin): Booking {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ServiceRequestStatus::Converted) {
                throw ValidationException::withMessages([
                    'status' => 'This request was already converted to a booking.',
                ]);
            }

            if ($locked->status === ServiceRequestStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'A cancelled request cannot be assigned.',
                ]);
            }

            $booking = $locked->activeBooking();
            $previousWorker = null;

            if ($booking !== null) {
                if ($booking->status !== BookingStatus::Pending) {
                    throw ValidationException::withMessages([
                        'status' => 'Only a pending booking can be reassigned. Cancel the active booking first.',
                    ]);
                }

                if ($booking->worker_profile_id === $worker->id) {
                    return $booking;
                }

                // Phase 6: the worker being moved off loses access to
                // the booking's conversation.
                $previousWorker = $booking->workerProfile;

                $booking->assignments()
                    ->where('status', BookingAssignmentStatus::Pending)
                    ->update(['status' => BookingAssignmentStatus::Reassigned]);

                $booking->update(['worker_profile_id' => $worker->id]);

                $booking->conversation?->update(['worker_profile_id' => $worker->id]);

                BookingAssignment::create([
                    'booking_id' => $booking->id,
                    'service_request_id' => $locked->id,
                    'worker_profile_id' => $worker->id,
                    'assigned_by' => $admin->id,
                    'status' => BookingAssignmentStatus::Pending,
                ]);
            } else {
                $booking = Booking::create([
                    'service_request_id' => $locked->id,
                    'customer_id' => $locked->customer_id,
                    'worker_profile_id' => $worker->id,
                    'occupation_id' => $locked->occupation_id,
                    'location_id' => $locked->location_id,
                    'scheduled_at' => $this->scheduledAtFrom($locked),
                    'status' => BookingStatus::Pending,
                ]);

                $booking->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => BookingStatus::Pending->value,
                    'changed_by' => $admin->id,
                    'note' => 'Booking created by admin assignment.',
                ]);

                BookingAssignment::create([
                    'booking_id' => $booking->id,
                    'service_request_id' => $locked->id,
                    'worker_profile_id' => $worker->id,
                    'assigned_by' => $admin->id,
                    'status' => BookingAssignmentStatus::Pending,
                ]);
            }

            $locked->update(['status' => ServiceRequestStatus::Assigned]);

            $this->auditLogger->record(
                $admin,
                'booking.assigned',
                Booking::class,
                $booking->id,
                null,
                ['booking_number' => $booking->booking_number, 'worker_profile_id' => $worker->id, 'request_number' => $locked->request_number]
            );

            // Phase 6: customer + new worker are notified; on a
            // reassign the previous worker is told they were moved off.
            $this->notifications->notifyWorkerAssigned($booking->fresh(), $previousWorker);

            return $booking;
        });
    }

    /**
     * The single choke point for every booking status change. Enforces the
     * transition map AND who may perform each step. Throws
     * ValidationException (422) for an illegal transition and
     * AuthorizationException (403) when the actor may not perform it.
     *
     * Phase 8: $finalAmount is the cash amount agreed for the work,
     * supplied by whoever completes the booking (worker marking done,
     * or customer confirming completion). It is stored only when the
     * booking has no final amount yet. Commission is then recorded
     * from it in the same transaction — or not recorded at all when no
     * amount was supplied or no active commission rule exists.
     */
    public function transitionBooking(
        Booking $booking,
        BookingStatus $to,
        User $actor,
        ?string $note = null,
        ?string $reason = null,
        ?float $finalAmount = null,
    ): Booking {
        return DB::transaction(function () use ($booking, $to, $actor, $note, $reason, $finalAmount): Booking {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $this->ensureTransitionAllowed($locked, $from, $to, $actor);

            $updates = ['status' => $to];
            if ($to === BookingStatus::Completed) {
                $updates['completed_at'] = now();

                if ($finalAmount !== null) {
                    if ($finalAmount < 0 || $finalAmount > 10000000) {
                        throw ValidationException::withMessages([
                            'final_amount' => 'The final amount must be between 0 and 10,000,000.',
                        ]);
                    }

                    // First amount wins: a later actor cannot quietly
                    // change what the work was agreed to cost.
                    if ($locked->final_amount === null) {
                        $updates['final_amount'] = $finalAmount;
                    }
                }
            }
            if ($to === BookingStatus::Cancelled) {
                $updates['cancelled_at'] = now();
                $updates['cancellation_reason'] = $reason;
            }

            $locked->update($updates);

            $locked->statusHistories()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by' => $actor->id,
                'note' => $note,
            ]);

            // Keep the assignment record in step with the worker's response.
            if (in_array($to, [BookingStatus::Accepted, BookingStatus::Declined], true) && $locked->worker_profile_id !== null) {
                $locked->assignments()
                    ->where('worker_profile_id', $locked->worker_profile_id)
                    ->where('status', BookingAssignmentStatus::Pending)
                    ->update([
                        'status' => $to === BookingStatus::Accepted ? BookingAssignmentStatus::Accepted : BookingAssignmentStatus::Declined,
                        'responded_at' => now(),
                        'notes' => $note,
                    ]);
            }

            // A declined pending booking frees its request: it returns to
            // `open` so the customer or admin can assign another worker.
            if ($to === BookingStatus::Declined && $locked->service_request_id !== null) {
                $serviceRequest = ServiceRequest::whereKey($locked->service_request_id)->lockForUpdate()->first();
                if ($serviceRequest !== null && $serviceRequest->status === ServiceRequestStatus::Assigned) {
                    $serviceRequest->update(['status' => ServiceRequestStatus::Open]);
                }
            }

            $this->auditLogger->record(
                $actor,
                'booking.status_changed',
                Booking::class,
                $locked->id,
                ['status' => $from->value],
                ['status' => $to->value, 'note' => $note]
            );

            // Phase 6: the other participant is notified (both, when
            // an admin made the change — e.g. admin cancel or dispute
            // resolution). A status change cannot happen without this.
            $this->notifications->notifyBookingStatusChanged($locked->fresh(), $from->value, $to->value, $actor);

            // Phase 8: completing a booking records the commission split
            // from final_amount in this same transaction (or nothing,
            // when no amount was supplied or no active rule exists).
            // Cancelling a booking that was already completed (dispute
            // resolved) records a reversal entry instead of rewriting
            // history.
            if ($to === BookingStatus::Completed) {
                $this->commissions->recordForCompletedBooking($locked->fresh());
            }

            if ($to === BookingStatus::Cancelled && $from === BookingStatus::Disputed) {
                $this->commissions->reverseForBooking($locked->fresh(), $actor);
            }

            return $locked->fresh();
        });
    }

    /** Admin-only resolution of a disputed booking: disputed -> cancelled. */
    public function resolveDispute(Booking $booking, User $admin, ?string $note = null): Booking
    {
        if (! $admin->can('bookings.manage')) {
            throw new AuthorizationException('You do not have permission to resolve disputes.');
        }

        return $this->transitionBooking($booking, BookingStatus::Cancelled, $admin, $note ?? 'Dispute resolved by admin: booking cancelled.');
    }

    /**
     * @return array{from: BookingStatus, allowed: list<BookingStatus>}
     */
    public static function transitions(): array
    {
        return [
            BookingStatus::Pending->value => [BookingStatus::Accepted, BookingStatus::Declined, BookingStatus::Cancelled],
            BookingStatus::Accepted->value => [BookingStatus::Confirmed, BookingStatus::Cancelled],
            BookingStatus::Confirmed->value => [BookingStatus::InProgress, BookingStatus::Cancelled],
            BookingStatus::InProgress->value => [BookingStatus::Completed, BookingStatus::Cancelled, BookingStatus::Disputed],
            BookingStatus::Completed->value => [BookingStatus::Disputed],
            BookingStatus::Cancelled->value => [],
            BookingStatus::Declined->value => [],
            BookingStatus::Disputed->value => [BookingStatus::Cancelled],
        ];
    }

    private function ensureTransitionAllowed(Booking $booking, BookingStatus $from, BookingStatus $to, User $actor): void
    {
        $allowed = self::transitions()[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "A booking cannot move from {$from->value} to {$to->value}.",
            ]);
        }

        $isAdmin = $actor->can('bookings.manage');
        $isCustomer = $booking->isOwnedBy($actor);
        $isWorker = $booking->isWorker($actor);

        if (! $isAdmin && ! $isCustomer && ! $isWorker) {
            throw new AuthorizationException('You are not a participant in this booking.');
        }

        $actorMay = match (true) {
            $to === BookingStatus::Accepted || $to === BookingStatus::Declined => $isWorker,
            $to === BookingStatus::Confirmed => $isCustomer || $isAdmin,
            $to === BookingStatus::InProgress => $isWorker || $isAdmin,
            $to === BookingStatus::Completed => $isWorker || $isCustomer,
            $to === BookingStatus::Disputed => $isCustomer || $isWorker,
            // Cancelled: any participant, plus admin. Disputed -> cancelled is admin-only.
            $to === BookingStatus::Cancelled && $from === BookingStatus::Disputed => $isAdmin,
            $to === BookingStatus::Cancelled => $isCustomer || $isWorker || $isAdmin,
            default => false,
        };

        if (! $actorMay) {
            throw new AuthorizationException("You cannot move this booking to {$to->value}.");
        }
    }

    private function ensurePublishedWorker(WorkerProfile $worker): void
    {
        $published = WorkerProfile::published()->whereKey($worker->id)->exists();

        if (! $published) {
            throw ValidationException::withMessages([
                'worker_profile_id' => 'Only approved and published workers can be selected or assigned.',
            ]);
        }
    }

    private function scheduledAtFrom(ServiceRequest $request): ?\DateTimeImmutable
    {
        if ($request->preferred_date === null) {
            return null;
        }

        $hour = match ($request->preferred_time_slot) {
            'morning' => 9,
            'afternoon' => 14,
            'evening' => 17,
            default => 10,
        };

        return $request->preferred_date->setTime($hour, 0)->toImmutable();
    }
}
