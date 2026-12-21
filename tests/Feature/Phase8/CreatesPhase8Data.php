<?php

namespace Tests\Feature\Phase8;

use App\Enums\BookingStatus;
use App\Enums\CommissionRuleScope;
use App\Models\Booking;
use App\Models\CommissionRule;
use App\Models\CommissionTransaction;
use App\Models\User;
use App\Services\BookingService;
use Tests\Feature\Phase7\CreatesPhase7Data;

/**
 * Phase 8 helpers. Builds on the Phase 7 data trait: a published
 * electrician in Mardan, a customer, a super_admin, and bookings
 * driven through BookingService to completed — with a final cash
 * amount, so commission can be computed from real data.
 */
trait CreatesPhase8Data
{
    use CreatesPhase7Data;

    protected function staffUser(): User
    {
        $user = User::factory()->create([
            'phone' => '0305'.fake()->unique()->numerify('#######'),
            'email' => 'staff-'.fake()->unique()->word().'@example.com',
        ]);
        $user->assignRole('admin_staff');

        return $user;
    }

    protected function globalRule(float $percentage = 10, array $overrides = []): CommissionRule
    {
        return CommissionRule::factory()->create(array_merge([
            'name' => 'Global '.$percentage.'%',
            'scope' => CommissionRuleScope::Global,
            'percentage' => $percentage,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Like acceptedBooking(), but never reuses an earlier booking:
     * pendingBooking() returns Booking::firstOrFail(), which is the
     * WRONG booking once a test has already completed one. This
     * helper fetches the booking by its own service request instead,
     * so a test can complete several bookings in a row.
     *
     * @return array{User, \App\Models\WorkerProfile, User, Booking}
     */
    protected function freshAcceptedBooking(): array
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->assignWorker($request, $worker, $admin);
        $booking = Booking::where('service_request_id', $request->id)->firstOrFail();

        app(BookingService::class)->transitionBooking(
            $booking, BookingStatus::Accepted, $worker->user, 'Accepted'
        );

        return [$customer, $worker, $admin, $booking->fresh()];
    }

    /**
     * A booking driven all the way to completed WITH a final cash
     * amount. When $rulePercentage is not null, a global rule at that
     * percentage is created first.
     *
     * @return array{User, \App\Models\WorkerProfile, User, Booking}
     */
    protected function completedBookingWithAmount(float $amount = 10000, ?float $rulePercentage = 10): array
    {
        if ($rulePercentage !== null) {
            $this->globalRule($rulePercentage);
        }

        [$customer, $worker, $admin, $booking] = $this->freshAcceptedBooking();
        $service = app(BookingService::class);

        $service->transitionBooking($booking, BookingStatus::Confirmed, $customer, 'Confirmed');
        $service->transitionBooking($booking, BookingStatus::InProgress, $worker->user, 'Started');
        $service->transitionBooking($booking, BookingStatus::Completed, $worker->user, 'Done', null, $amount);

        return [$customer, $worker, $admin, $booking->fresh()];
    }

    protected function commissionFor(Booking $booking): ?CommissionTransaction
    {
        return CommissionTransaction::where('booking_id', $booking->id)
            ->where('entry_type', 'commission')
            ->first();
    }
}
