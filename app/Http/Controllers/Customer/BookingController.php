<?php

namespace App\Http\Controllers\Customer;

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
        $status = trim((string) $request->string('status'));

        $bookings = Booking::forCustomer($user->id)
            ->with(['occupation:id,name_en,name_ur,name_ps', 'location:id,name_en,name_ur,name_ps', 'workerProfile:id,display_name', 'serviceRequest:id,request_number,title,address_summary'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $b) => $b->toArrayFor($user));

        return Inertia::render('Bookings/Index', [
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
            'workerProfile:id,display_name,user_id',
            'workerProfile.user:id,phone,email',
            'serviceRequest:id,request_number,title,description,address_summary',
            'statusHistories.changedBy:id,name',
        ]);

        return Inertia::render('Bookings/Show', [
            'booking' => $booking->toArrayFor($user),
            'history' => $booking->statusHistories->map(fn ($h) => $h->toArrayFor())->values()->all(),
            // Phase 7 — the customer's review of this booking, if any, and
            // their complaints on it (visible to participants only).
            'review' => $booking->review?->toPublicArray(),
            'complaints' => $booking->complaints->map(fn ($c) => $c->toArrayFor($user))->values()->all(),
            // Phase 8 — the customer sees only the cash payments on
            // their own booking, never the commission split.
            'finance' => $this->commissions->financeForBooking($booking, $user),
        ]);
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
            'Booking cancelled by customer.',
            $validated['reason'] ?? null
        );

        return back()->with('success', 'Booking cancelled.');
    }

    /** Customer confirms the accepted booking: accepted -> confirmed. */
    public function confirm(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Confirmed,
            $request->user(),
            'Customer confirmed the booking.'
        );

        return back()->with('success', 'Booking confirmed.');
    }

    /** Customer confirms the work is done: in_progress -> completed. */
    public function confirmCompleted(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        // Phase 8: the customer may confirm the cash amount for the
        // work. It is stored only when the booking has no final amount
        // yet, and it is what the commission is computed from.
        $validated = $request->validate([
            'final_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Completed,
            $request->user(),
            'Customer confirmed completion.',
            null,
            isset($validated['final_amount']) ? (float) $validated['final_amount'] : null
        );

        return back()->with('success', 'Booking marked as completed.');
    }

    /** Customer raises a dispute on an in-progress or completed booking. */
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
