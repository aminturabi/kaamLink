<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintCategory;
use App\Models\Booking;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 7 — Complaints (participant side).
 *
 * Either booking participant — the customer or the assigned worker —
 * can file a complaint on a booking and view their own complaints.
 * Complaints are never public. Filing never changes the booking
 * status (a disputed booking is the separate Phase 5 state).
 */
class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    /** Complaints the logged-in user filed, or filed on their bookings. */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $complaints = Complaint::with(['booking:id,booking_number', 'filer:id,name'])
            ->where(function ($q) use ($user): void {
                $q->where('filed_by', $user->id)
                    ->orWhereHas('booking', fn ($b) => $b->where('customer_id', $user->id)
                        ->orWhereHas('workerProfile', fn ($w) => $w->where('user_id', $user->id)));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Complaint $c) => $c->toArrayFor($user));

        return Inertia::render('Complaints/Index', ['complaints' => $complaints]);
    }

    public function show(Request $request, Complaint $complaint): Response
    {
        Gate::authorize('view', $complaint);

        return Inertia::render('Complaints/Show', [
            'complaint' => $complaint->load(['booking:id,booking_number', 'filer:id,name'])->toArrayFor($request->user()),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:'.implode(',', ComplaintCategory::values())],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $this->complaints->fileComplaint($booking, $request->user(), $validated['category'], $validated['description']);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Your complaint has been filed. An admin will review it.');
    }
}
