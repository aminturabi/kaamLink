<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Phase 6 — Communication & Notifications.
 *
 * Database channel ONLY. No SMS provider, no paid email service, no
 * push. The payload carries translation keys plus safe identifiers
 * (booking/request numbers, status, display names) — never a phone
 * number, email address, or exact home address. The frontend renders
 * `title_key` / `body_key` through the normal `t(key, fallback)`
 * translation lookup, so the notification reads in the recipient's
 * own language.
 *
 * Kinds:
 *   request_created       — a new service request for a worker
 *   request_accepted      — a worker accepted a request (to customer)
 *   request_declined      — a worker declined a request (to customer)
 *   booking_status_changed— a booking moved to a new status
 *   worker_assigned       — admin assigned a worker (to customer + worker)
 *   worker_reassigned_away— admin moved the booking to another worker
 *   message_received      — a new message in a booking conversation
 *   review_submitted      — a customer reviewed a completed booking (to worker)
 *   complaint_filed       — a complaint was filed (to admins + other participant)
 *   complaint_updated     — a complaint changed status (to filer + other participant)
 *   settlement_paid       — a commission settlement was fully paid in cash (to worker)
 */
class KaamLinkNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly string $kind,
        public readonly array $data,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge(['kind' => $this->kind], $this->data);
    }
}
