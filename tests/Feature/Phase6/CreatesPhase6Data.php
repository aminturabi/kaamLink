<?php

namespace Tests\Feature\Phase6;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\BookingService;
use Tests\Feature\Phase5\CreatesPhase5Data;

/**
 * Phase 6 helpers. Builds on the Phase 5 data trait: a published
 * electrician in Mardan, a customer, an admin, and bookings driven
 * through BookingService so the Phase 6 notifications fire exactly
 * as they do in production.
 */
trait CreatesPhase6Data
{
    use CreatesPhase5Data;

    protected function pendingBooking(): array
    {
        $customer = $this->customer();
        $admin = $this->adminUser();
        $worker = $this->publishedElectricianInMardan();
        $request = $this->openRequest($customer);

        app(BookingService::class)->assignWorker($request, $worker, $admin);

        return [$customer, $worker, $admin, Booking::firstOrFail()];
    }

    protected function acceptedBooking(): array
    {
        [$customer, $worker, $admin, $booking] = $this->pendingBooking();

        app(BookingService::class)->transitionBooking(
            $booking,
            BookingStatus::Accepted,
            $worker->user,
            'Accepted'
        );

        return [$customer, $worker, $admin, $booking->fresh()];
    }

    protected function secondWorker(): WorkerProfile
    {
        $worker = $this->publishedWorker(['display_name' => 'Second Electrician'], $this->workerUser());
        $this->attachOccupation($worker, $this->electrician);
        $this->attachLocation($worker, $this->mardan);

        return $worker;
    }

    /** Count a user's unread notifications of one kind. */
    protected function unreadOfKind(User $user, string $kind): int
    {
        return $user->fresh()->unreadNotifications
            ->filter(fn ($n) => ($n->data['kind'] ?? null) === $kind)
            ->count();
    }

    protected function totalUnread(User $user): int
    {
        return $user->fresh()->unreadNotifications()->count();
    }
}
