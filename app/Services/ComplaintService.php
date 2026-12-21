<?php

namespace App\Services;

use App\Enums\ComplaintStatus;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 7 — Complaints.
 *
 * Single choke point for complaint writes. Rules (server-enforced):
 *  - Only a booking participant (customer or assigned worker) can file.
 *  - One active (open/under_review) complaint per filer per booking.
 *  - Filing a complaint never changes the booking status — a disputed
 *    booking is the separate Phase 5 state.
 *  - Transitions are admin-only (complaints.manage) and server-enforced:
 *    open -> under_review|resolved|rejected; under_review -> resolved|rejected;
 *    resolved/rejected are terminal.
 *  - Every filing and transition is audit-logged and notifies the admins
 *    plus the other participant (via NotificationService).
 */
class ComplaintService
{
    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        'open' => ['under_review', 'resolved', 'rejected'],
        'under_review' => ['resolved', 'rejected'],
        'resolved' => [],
        'rejected' => [],
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function fileComplaint(Booking $booking, User $filer, string $category, string $description): Complaint
    {
        if (! $booking->isOwnedBy($filer) && ! $booking->isWorker($filer)) {
            throw new AuthorizationException('Only a participant of a booking can file a complaint about it.');
        }

        return DB::transaction(function () use ($booking, $filer, $category, $description): Complaint {
            $existing = Complaint::where('booking_id', $booking->id)
                ->where('filed_by', $filer->id)
                ->whereIn('status', ['open', 'under_review'])
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'complaint' => 'You already have an open complaint for this booking.',
                ]);
            }

            $complaint = Complaint::create([
                'booking_id' => $booking->id,
                'filed_by' => $filer->id,
                'category' => $category,
                'description' => $description,
                'status' => ComplaintStatus::Open->value,
            ]);

            $this->auditLogger->record($filer, 'complaint.filed', Complaint::class, $complaint->id, null, [
                'booking_number' => $booking->booking_number,
                'category' => $category,
            ]);

            $this->notifications->notifyComplaintFiled($complaint);

            return $complaint;
        });
    }

    public function transitionComplaint(Complaint $complaint, User $admin, string $to, ?string $adminNotes): Complaint
    {
        if (! $admin->can('complaints.manage')) {
            throw new AuthorizationException('Only an admin can triage complaints.');
        }

        $allowed = self::TRANSITIONS[$complaint->status->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "A complaint cannot move from {$complaint->status->value} to {$to}.",
            ]);
        }

        return DB::transaction(function () use ($complaint, $admin, $to, $adminNotes): Complaint {
            $from = $complaint->status->value;
            $status = ComplaintStatus::from($to);

            $complaint->update([
                'status' => $status->value,
                'admin_notes' => $adminNotes ?? $complaint->admin_notes,
                'resolved_at' => $status->isTerminal() ? now() : null,
                'resolved_by' => $status->isTerminal() ? $admin->id : null,
            ]);

            $this->auditLogger->record($admin, 'complaint.status_changed', Complaint::class, $complaint->id, [
                'status' => $from,
            ], [
                'status' => $to,
            ]);

            $this->notifications->notifyComplaintUpdated($complaint);

            return $complaint->fresh();
        });
    }
}
