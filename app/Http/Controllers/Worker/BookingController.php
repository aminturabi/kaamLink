<?php

namespace App\Http\Controllers\Worker;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\CommissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly CommissionService $commissions,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->workerProfile;
        abort_unless($profile !== null, 403, 'A worker profile is required.');

        $status = trim((string) $request->string('status'));

        $bookings = Booking::forWorkerProfile($profile->id)
            ->with(['occupation:id,name_en,name_ur,name_ps', 'location:id,name_en,name_ur,name_ps', 'serviceRequest:id,request_number,title,address_summary', 'customer:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $b) => $b->toArrayFor($user));

        return Inertia::render('Worker/Bookings/Index', [
            'bookings' => $bookings,
            'statusFilter' => $status,
            'statuses' => BookingStatus::values(),
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $user = $request->user();
        $booking->load([
            'occupation:id,name_en,name_ur,name_ps',
            'location:id,name_en,name_ur,name_ps',
            'customer:id,name,phone,email',
            'serviceRequest:id,request_number,title,description,address_summary',
            'statusHistories.changedBy:id,name',
        ]);

        return Inertia::render('Worker/Bookings/Show', [
            'booking' => $booking->toArrayFor($user),
            'history' => $booking->statusHistories->map(fn ($h) => $h->toArrayFor())->values()->all(),
            // Phase 7 — the review of this worker's work, if any, and
            // complaints on this booking (visible to participants only).
            'review' => $booking->review?->toPublicArray(),
            'complaints' => $booking->complaints->map(fn ($c) => $c->toArrayFor($user))->values()->all(),
            // Phase 8 — the commission split and cash payments for this
            // booking (the assigned worker sees their own split).
            'finance' => $this->commissions->financeForBooking($booking, $user),
        ]);
    }

    public function accept(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $this->bookingService->transitionBooking($booking, BookingStatus::Accepted, $request->user(), 'Worker accepted the booking.');

        return back()->with('success', 'Booking accepted.');
    }

    public function decline(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->transitionBooking($booking, BookingStatus::Declined, $request->user(), $validated['note'] ?? 'Worker declined the booking.');

        return back()->with('success', 'Booking declined.');
    }

    /** Worker starts the work: confirmed -> in_progress. */
    public function start(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $this->bookingService->transitionBooking($booking, BookingStatus::InProgress, $request->user(), 'Work started.');

        return back()->with('success', 'Work started.');
    }

    /** Worker marks the work done: in_progress -> completed. */
    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        // Phase 8: the worker records the cash amount agreed for the
        // work. It is stored only when the booking has no final amount
        // yet, and it is what the commission is computed from.
        $validated = $request->validate([
            'final_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Completed,
            $request->user(),
            'Worker marked the work as completed.',
            null,
            isset($validated['final_amount']) ? (float) $validated['final_amount'] : null
        );

        return back()->with('success', 'Booking marked as completed.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Cancelled,
            $request->user(),
            'Booking cancelled by worker.',
            $validated['reason'] ?? null
        );

        return back()->with('success', 'Booking cancelled.');
    }

    /** Worker raises a dispute on an in-progress or completed booking. */
    public function dispute(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Disputed,
            $request->user(),
            $validated['reason']
        );

        return back()->with('success', 'Dispute raised. An administrator will review it.');
    }
}
