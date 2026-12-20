<?php

namespace Tests\Feature\Phase6;

use App\Enums\BookingStatus;
use App\Services\BookingService;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use CreatesPhase6Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_request_created_notifies_selected_worker_only(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();
        $stranger = $this->customer();

        app(BookingService::class)->createRequest(
            $customer,
            $this->requestPayload(['preferred_worker_profile_id' => $worker->id])
        );

        $this->assertSame(1, $this->unreadOfKind($worker->user, 'request_created'));
        $this->assertSame(0, $this->totalUnread($customer));
        $this->assertSame(0, $this->totalUnread($stranger));
    }

    public function test_request_created_notifies_matching_workers_only(): void
    {
        $customer = $this->customer();
        $matching = $this->publishedElectricianInMardan();

        // A published plumber in Peshawar does not match an electrician
        // request in Mardan and must not be notified.
        $nonMatching = $this->publishedWorker(['display_name' => 'Peshawar Plumber'], $this->workerUser());
        $this->attachOccupation($nonMatching, $this->plumber);
        $this->attachLocation($nonMatching, $this->peshawar);

        app(BookingService::class)->createRequest($customer, $this->requestPayload());

        $this->assertSame(1, $this->unreadOfKind($matching->user, 'request_created'));
        $this->assertSame(0, $this->totalUnread($nonMatching->user));
    }

    public function test_worker_accept_notifies_customer_only(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->acceptRequest($request, $worker, $worker->user);

        $this->assertSame(1, $this->unreadOfKind($customer, 'request_accepted'));
        $this->assertSame(0, $this->totalUnread($worker->user));
    }

    public function test_worker_decline_of_open_request_notifies_customer(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->declineRequest($request, $worker, $worker->user, 'Too far.');

        $this->assertSame(1, $this->unreadOfKind($customer, 'request_declined'));
        $this->assertSame(0, $this->totalUnread($worker->user));
    }

    public function test_booking_status_change_notifies_only_the_other_participant(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $service = app(BookingService::class);

        $workerBefore = $this->unreadOfKind($worker->user, 'booking_status_changed');
        $customerBefore = $this->unreadOfKind($customer, 'booking_status_changed');

        // Customer confirms: only the worker is notified.
        $service->transitionBooking($booking->fresh(), BookingStatus::Confirmed, $customer, 'Confirmed');
        $this->assertSame($workerBefore + 1, $this->unreadOfKind($worker->user, 'booking_status_changed'));
        $this->assertSame($customerBefore, $this->unreadOfKind($customer, 'booking_status_changed'));

        // Worker starts: only the customer is notified.
        $service->transitionBooking($booking->fresh(), BookingStatus::InProgress, $worker->user, 'Started');
        $this->assertSame($customerBefore + 1, $this->unreadOfKind($customer, 'booking_status_changed'));
        $this->assertSame($workerBefore + 1, $this->unreadOfKind($worker->user, 'booking_status_changed'));
    }

    public function test_admin_cancel_notifies_both_participants(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        app(BookingService::class)->transitionBooking(
            $booking->fresh(),
            BookingStatus::Cancelled,
            $admin,
            'Cancelled by admin.'
        );

        // Customer already had 1 (worker accepted); the admin cancel
        // adds one more. Worker had 0; the cancel is their first.
        $this->assertSame(2, $this->unreadOfKind($customer, 'booking_status_changed'));
        $this->assertSame(1, $this->unreadOfKind($worker->user, 'booking_status_changed'));
        $this->assertSame(0, $this->totalUnread($admin));
    }

    public function test_admin_assign_notifies_customer_and_new_worker(): void
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->assignWorker($request, $worker, $admin);

        $this->assertSame(1, $this->unreadOfKind($customer, 'worker_assigned'));
        $this->assertSame(1, $this->unreadOfKind($worker->user, 'worker_assigned'));
        $this->assertSame(0, $this->totalUnread($admin));
    }

    public function test_admin_reassign_notifies_old_worker_they_were_moved_off(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $second = $this->secondWorker();

        app(BookingService::class)->assignWorker($booking->serviceRequest, $second, $admin);

        $this->assertSame(1, $this->unreadOfKind($second->user, 'worker_assigned'));
        $this->assertSame(1, $this->unreadOfKind($worker->user, 'worker_reassigned_away'));
        // The customer gets one assignment notice per assign call.
        $this->assertSame(2, $this->unreadOfKind($customer, 'worker_assigned'));
    }

    public function test_dispute_resolution_notifies_both_participants(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking->fresh(), BookingStatus::Confirmed, $customer, 'Confirmed');
        $service->transitionBooking($booking->fresh(), BookingStatus::InProgress, $worker->user, 'Started');
        $service->transitionBooking($booking->fresh(), BookingStatus::Disputed, $customer, 'Work not done.');

        // Confirm went to the worker, start went to the customer, and
        // the dispute went to the worker: 2 each so far.
        $this->assertSame(2, $this->unreadOfKind($worker->user, 'booking_status_changed'));
        $this->assertSame(2, $this->unreadOfKind($customer, 'booking_status_changed'));

        $service->resolveDispute($booking->fresh(), $admin, 'Resolved: cancelled.');

        // Admin resolution notifies BOTH participants.
        $this->assertSame(3, $this->unreadOfKind($worker->user, 'booking_status_changed'));
        $this->assertSame(3, $this->unreadOfKind($customer, 'booking_status_changed'));
    }

    public function test_notification_payload_contains_no_private_data(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        app(BookingService::class)->transitionBooking(
            $booking->fresh(),
            BookingStatus::Confirmed,
            $customer,
            'Confirmed'
        );

        $notification = $worker->user->fresh()->unreadNotifications
            ->first(fn ($n) => ($n->data['kind'] ?? null) === 'booking_status_changed');

        $this->assertNotNull($notification);
        $payload = json_encode($notification->data);
        $this->assertStringNotContainsString($customer->phone, $payload);
        $this->assertStringNotContainsString($customer->email, $payload);
        $this->assertStringNotContainsString((string) $booking->serviceRequest->address_summary, $payload);
        $this->assertArrayNotHasKey('phone', $notification->data);
        $this->assertArrayNotHasKey('email', $notification->data);
        $this->assertArrayNotHasKey('address_summary', $notification->data);
    }
}
