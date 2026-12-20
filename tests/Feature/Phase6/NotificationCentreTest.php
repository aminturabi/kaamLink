<?php

namespace Tests\Feature\Phase6;

use App\Services\BookingService;
use Tests\TestCase;

class NotificationCentreTest extends TestCase
{
    use CreatesPhase6Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_centre_lists_only_the_users_own_notifications_with_unread_count(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $stranger = $this->customer();

        // Customer: 1 worker_assigned + 1 booking_status_changed (accept).
        // Worker: 1 worker_assigned.
        $response = $this->actingAs($customer)->get('/notifications');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Notifications/Index')
            ->where('unreadCount', 2)
            ->has('notifications.data', 2)
        );

        $response = $this->actingAs($worker->user)->get('/notifications');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('unreadCount', 1)
            ->has('notifications.data', 1)
        );

        $this->actingAs($stranger)->get('/notifications')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('unreadCount', 0)
                ->has('notifications.data', 0)
            );
    }

    public function test_mark_one_read_updates_unread_count(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $notification = $customer->fresh()->unreadNotifications()->firstOrFail();

        $this->actingAs($customer)
            ->patch("/notifications/{$notification->id}/read")
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(1, $this->totalUnread($customer));
    }

    public function test_mark_all_read_clears_unread_count(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $this->assertSame(2, $this->totalUnread($customer));

        $this->actingAs($customer)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $this->totalUnread($customer));
        $this->assertSame(1, $this->totalUnread($worker->user));
    }

    public function test_cannot_mark_another_users_notification_read(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $workersNotification = $worker->user->fresh()->unreadNotifications()->firstOrFail();

        $this->actingAs($customer)
            ->patch("/notifications/{$workersNotification->id}/read")
            ->assertNotFound();

        $this->assertNull($workersNotification->fresh()->read_at);
    }

    public function test_unread_count_is_shared_with_every_page_for_the_bell(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $this->actingAs($customer)->get('/requests')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.unread_notifications_count', 2)
            );

        $this->actingAs($worker->user)->get('/worker/bookings')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.unread_notifications_count', 1)
            );
    }

    public function test_request_created_notification_appears_in_the_centre(): void
    {
        $customer = $this->customer();
        $worker = $this->publishedElectricianInMardan();

        app(BookingService::class)->createRequest(
            $customer,
            $this->requestPayload(['preferred_worker_profile_id' => $worker->id])
        );

        $this->actingAs($worker->user)->get('/notifications')->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('unreadCount', 1)
                ->where('notifications.data.0.kind', 'request_created')
                ->where('notifications.data.0.target_type', 'request')
            );
    }
}
