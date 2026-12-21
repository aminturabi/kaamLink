<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\WorkerProfile;
use App\Services\AuditLogger;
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
        private readonly AuditLogger $auditLogger,
        private readonly CommissionService $commissions,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Booking::class);

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $bookings = Booking::query()
            ->with(['occupation:id,name_en', 'location:id,name_en', 'customer:id,name', 'workerProfile:id,display_name'])
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('booking_number', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Booking $b) => [
                'id' => $b->id,
                'booking_number' => $b->booking_number,
                'status' => $b->status->value,
                'customer_name' => $b->customer?->name,
                'worker_name' => $b->workerProfile?->display_name,
                'occupation_name' => $b->occupation?->name_en,
                'location_name' => $b->location?->name_en,
                'scheduled_at' => $b->scheduled_at?->toDateTimeString(),
                'created_at' => $b->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('Admin/Bookings/Index', [
            'bookings' => $bookings,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => BookingStatus::values(),
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        $user = $request->user();
        $adminPrivateAccess = $user->can('contacts.view_private');
        if ($adminPrivateAccess) {
            $this->auditLogger->record($user, 'admin.view_private_contact', Booking::class, $booking->id, null, [
                'booking_number' => $booking->booking_number,
            ]);
        }

        $locale = app()->getLocale();
        $booking->load([
            'occupation:id,name_en,name_ur,name_ps',
            'location:id,name_en,name_ur,name_ps',
            'customer:id,name,phone,email',
            'workerProfile:id,display_name,user_id',
            'workerProfile.user:id,phone,email',
            'serviceRequest:id,request_number,title,description,address_summary',
            'statusHistories.changedBy:id,name',
            'assignments.workerProfile:id,display_name',
        ]);

        return Inertia::render('Admin/Bookings/Show', [
            'booking' => $booking->toArrayFor($user, $locale, $adminPrivateAccess),
            'history' => $booking->statusHistories->map(fn ($h) => $h->toArrayFor())->values()->all(),
            // Phase 7 — review and complaints on this booking, for admin.
            'review' => $booking->review?->toAdminArray(),
            'complaints' => $booking->complaints->map(fn ($c) => $c->toArrayFor($user))->values()->all(),
            // Phase 8 — the commission split and cash payments.
            'finance' => $this->commissions->financeForBooking($booking, $user),
            'assignments' => $booking->assignments->map(fn (\App\Models\BookingAssignment $a) => [
                'id' => $a->id,
                'worker' => $a->workerProfile?->display_name,
                'status' => $a->status->value,
                'responded_at' => $a->responded_at?->toDateTimeString(),
                'notes' => $a->notes,
            ])->values()->all(),
            'assignableWorkers' => WorkerProfile::published()
                ->orderBy('display_name')
                ->get(['id', 'display_name'])
                ->map(fn (WorkerProfile $w) => ['id' => $w->id, 'display_name' => $w->display_name])
                ->all(),
        ]);
    }

    /** Reassign a pending booking (or assign via its request) to another published worker. */
    public function reassign(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('manage', $booking);

        $validated = $request->validate([
            'worker_profile_id' => ['required', 'integer', 'exists:worker_profiles,id'],
        ]);

        $serviceRequest = $booking->serviceRequest;
        abort_unless($serviceRequest !== null, 422, 'This booking has no service request to reassign through.');

        $worker = WorkerProfile::findOrFail($validated['worker_profile_id']);
        $this->bookingService->assignWorker($serviceRequest, $worker, $request->user());

        return back()->with('success', 'Booking reassigned.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('manage', $booking);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->transitionBooking(
            $booking,
            BookingStatus::Cancelled,
            $request->user(),
            'Booking cancelled by admin.',
            $validated['reason'] ?? null
        );

        return back()->with('success', 'Booking cancelled.');
    }

    /** Admin review of a disputed booking: disputed -> cancelled. */
    public function resolveDispute(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('manage', $booking);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->bookingService->resolveDispute($booking, $request->user(), $validated['note'] ?? null);

        return back()->with('success', 'Dispute resolved: booking cancelled.');
    }
}
