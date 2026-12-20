<?php

namespace Tests\Feature\Phase6;

use App\Enums\BookingStatus;
use App\Models\Conversation;
use App\Services\BookingService;
use App\Services\MessagingService;
use Tests\TestCase;

class MessagingAccessTest extends TestCase
{
    use CreatesPhase6Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_participants_can_view_and_send_messages(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Hello, when will you arrive?'])
            ->assertRedirect();

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Tomorrow morning, inshallah.'])
            ->assertRedirect();

        $response = $this->actingAs($customer)->get("/bookings/{$booking->id}/conversation");
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Bookings/Conversation')
            ->has('messages.data', 2)
            ->where('messages.data.0.body', 'Hello, when will you arrive?')
            ->where('messages.data.0.sender_role', 'customer')
            ->where('messages.data.1.body', 'Tomorrow morning, inshallah.')
            ->where('messages.data.1.sender_role', 'worker')
            ->where('conversation.can_send', true)
        );

        // Both messages created a message-received notification for the
        // other participant.
        $this->assertSame(1, $this->unreadOfKind($worker->user, 'message_received'));
        $this->assertSame(1, $this->unreadOfKind($customer, 'message_received'));
    }

    public function test_non_participant_gets_403_on_conversation_and_messages(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $stranger = $this->customer();

        $this->actingAs($stranger)->get("/bookings/{$booking->id}/conversation")->assertForbidden();
        $this->actingAs($stranger)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Let me in.'])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_reassigned_worker_loses_access_to_the_conversation(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        $second = $this->secondWorker();

        // The first worker messages the customer (creates the conversation).
        app(MessagingService::class)->sendMessage($booking->fresh(), $worker->user, 'I can come tomorrow.');
        $this->assertDatabaseCount('messages', 1);

        app(BookingService::class)->assignWorker($booking->serviceRequest, $second, $admin);

        $this->actingAs($worker->user)->get("/bookings/{$booking->id}/conversation")->assertForbidden();
        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Still me.'])
            ->assertForbidden();

        // The new worker can see the booking conversation.
        $this->actingAs($second->user)->get("/bookings/{$booking->id}/conversation")->assertOk();

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_cancelled_booking_blocks_sending_but_allows_reading(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        app(MessagingService::class)->sendMessage($booking->fresh(), $customer, 'See you tomorrow.');
        app(BookingService::class)->transitionBooking(
            $booking->fresh(),
            BookingStatus::Cancelled,
            $customer,
            'Cancelled by customer.'
        );

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'One more thing.'])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 1);

        // Reading the history is still allowed.
        $this->actingAs($customer)->get("/bookings/{$booking->id}/conversation")->assertOk();
    }

    public function test_declined_booking_blocks_sending(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        app(BookingService::class)->transitionBooking(
            $booking->fresh(),
            BookingStatus::Declined,
            $worker->user,
            'Declined.'
        );

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Sorry.'])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_admin_moderation_view_is_audit_logged_and_does_not_mark_read(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        app(MessagingService::class)->sendMessage($booking->fresh(), $worker->user, 'On my way.');

        $response = $this->actingAs($admin)->get("/admin/bookings/{$booking->id}/conversation");
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Bookings/Conversation')
            ->where('is_moderator', true)
            ->where('conversation.can_send', false)
            ->has('messages.data', 1)
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'conversation.moderated_view',
            'entity_type' => Conversation::class,
        ]);

        // The admin view did not mark the worker's message read.
        $this->assertDatabaseHas('messages', ['body' => 'On my way.', 'read_at' => null]);
    }

    public function test_admin_cannot_send_messages(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $this->actingAs($admin)
            ->post("/bookings/{$booking->id}/messages", ['body' => 'Admin here.'])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_viewing_a_conversation_marks_others_messages_read(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        app(MessagingService::class)->sendMessage($booking->fresh(), $worker->user, 'On my way.');

        $this->assertDatabaseHas('messages', ['body' => 'On my way.', 'read_at' => null]);

        $this->actingAs($customer)->get("/bookings/{$booking->id}/conversation")->assertOk();

        $this->assertDatabaseMissing('messages', ['body' => 'On my way.', 'read_at' => null]);
    }

    public function test_messages_are_ordered_and_paginated(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        $service = app(MessagingService::class);

        for ($i = 1; $i <= 25; $i++) {
            $service->sendMessage($booking->fresh(), $customer, "Message {$i}");
        }

        $response = $this->actingAs($customer)->get("/bookings/{$booking->id}/conversation?page=2");
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('messages.total', 25)
            ->where('messages.per_page', 20)
            ->has('messages.data', 5)
            ->where('messages.data.0.body', 'Message 21')
        );
    }

    public function test_conversation_for_missing_booking_is_404(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();

        $this->actingAs($customer)->get('/bookings/999999/conversation')->assertNotFound();
    }

    public function test_no_open_chat_without_a_booking(): void
    {
        // There is no route that opens a conversation except through a
        // booking id, and a service request alone has no conversation.
        $customer = $this->customer();
        $request = $this->openRequest($customer);

        $this->assertDatabaseCount('conversations', 0);
        $this->assertNull(Conversation::where('booking_id', $request->id)->first());
    }
}
