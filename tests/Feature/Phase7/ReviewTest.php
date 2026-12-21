<?php

namespace Tests\Feature\Phase7;

use App\Models\Review;
use App\Models\User;
use App\Services\BookingService;
use App\Enums\BookingStatus;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use CreatesPhase7Data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPhase5Catalog();
    }

    public function test_customer_can_review_a_completed_booking_and_rating_updates(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 4, 'comment' => 'Fixed it fast.'])
            ->assertRedirect();

        $this->assertDatabaseCount('reviews', 1);
        $review = Review::firstOrFail();
        $this->assertSame(4, $review->rating);
        $this->assertSame('Fixed it fast.', $review->comment);
        $this->assertFalse($review->is_hidden);

        // Average rating and completed-jobs count now come from real data.
        [$average, $jobs] = $this->workerProfileRating($worker);
        $this->assertSame('4.00', $average);
        $this->assertSame(1, $jobs);

        // The worker is notified about the review.
        $this->assertSame(1, $worker->user->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === 'review_submitted')->count());
    }

    public function test_review_rejected_for_pending_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 5])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_rejected_for_in_progress_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->acceptedBooking();
        app(BookingService::class)->transitionBooking($booking, BookingStatus::Confirmed, $customer, 'Confirmed');
        app(BookingService::class)->transitionBooking($booking, BookingStatus::InProgress, $worker->user, 'Started');

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 5])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_rejected_for_cancelled_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();
        app(BookingService::class)->transitionBooking($booking, BookingStatus::Cancelled, $customer, 'No longer needed');

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 5])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_only_one_review_per_booking(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $this->reviewFor($booking, $customer, $worker, 5);

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 1])
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 0])
            ->assertSessionHasErrors('rating');

        $this->actingAs($customer)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 6])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_only_the_booking_customer_can_review(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $stranger = $this->customer();

        $this->actingAs($stranger)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($worker->user)
            ->post("/bookings/{$booking->id}/reviews", ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_worker_can_reply_once_and_only_the_reviewed_worker(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $review = $this->reviewFor($booking, $customer, $worker, 5);

        $this->actingAs($worker->user)
            ->patch("/worker/reviews/{$review->id}/reply", ['reply' => 'Thank you!'])
            ->assertRedirect();

        $this->assertSame('Thank you!', $review->fresh()->worker_reply);
        $this->assertNotNull($review->fresh()->worker_reply_at);

        // A second reply is rejected.
        $this->actingAs($worker->user)
            ->patch("/worker/reviews/{$review->id}/reply", ['reply' => 'Again'])
            ->assertSessionHasErrors('reply');

        // Another worker cannot reply.
        $other = $this->secondWorker();
        $this->actingAs($other->user)
            ->patch("/worker/reviews/{$review->id}/reply", ['reply' => 'Not mine'])
            ->assertForbidden();
    }

    public function test_public_profile_shows_visible_reviews_without_private_contact(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $this->reviewFor($booking, $customer, $worker, 5, 'Excellent work, very polite.');

        $response = $this->get("/workers/{$worker->id}")->assertOk();

        $response->assertSee('Excellent work, very polite.');
        $response->assertSee($customer->name);
        $response->assertDontSee($customer->phone);
        $response->assertDontSee($customer->email);
    }

    public function test_average_uses_visible_reviews_only(): void
    {
        [$customer, $worker, $admin, $booking] = $this->completedBooking();
        $review = $this->reviewFor($booking, $customer, $worker, 2, 'Slow and sloppy work.');

        [$average] = $this->workerProfileRating($worker);
        $this->assertSame('2.00', $average);

        app(\App\Services\ReviewService::class)->hideReview($review, $admin);

        [$averageAfterHide] = $this->workerProfileRating($worker);
        $this->assertSame('0.00', $averageAfterHide);

        $this->get("/workers/{$worker->id}")->assertOk()->assertDontSee('Slow and sloppy work.');
    }
}
