<?php

namespace App\Http\Controllers\Worker;

use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function __construct(private readonly BookingService $bookingService) {}

    /** Incoming requests: directly selected, or matching occupation + location. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->workerProfile;
        abort_unless($profile !== null, 403, 'A worker profile is required.');

        $requests = ServiceRequest::incomingForWorker($profile)
            ->with(['occupation:id,name_en,name_ur,name_ps', 'location:id,name_en,name_ur,name_ps', 'preferredWorker:id,display_name'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ServiceRequest $r) => $r->toArrayFor($user));

        return Inertia::render('Worker/Requests/Index', [
            'requests' => $requests,
        ]);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $user = $request->user();
        $serviceRequest->load([
            'occupation:id,name_en,name_ur,name_ps',
            'location:id,name_en,name_ur,name_ps',
            'preferredWorker:id,display_name',
            'attachments',
        ]);

        return Inertia::render('Worker/Requests/Show', [
            'serviceRequest' => $serviceRequest->toArrayFor($user),
            'attachments' => $serviceRequest->attachments->map(fn (ServiceRequestAttachment $a) => $a->toArrayFor())->values()->all(),
            'canRespond' => in_array($serviceRequest->status, [ServiceRequestStatus::Open, ServiceRequestStatus::Assigned], true),
        ]);
    }

    /** Accept: converts the request into an accepted booking. */
    public function accept(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        Gate::authorize('view', $serviceRequest);

        $profile = $request->user()->workerProfile;
        abort_unless($profile !== null, 403, 'A worker profile is required.');

        $booking = $this->bookingService->acceptRequest($serviceRequest, $profile, $request->user());

        return redirect()
            ->route('worker.bookings.show', $booking)
            ->with('success', 'Request accepted. Booking created.');
    }

    /** Decline: recorded as a declined assignment; the request stays open. */
    public function decline(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        Gate::authorize('view', $serviceRequest);

        $profile = $request->user()->workerProfile;
        abort_unless($profile !== null, 403, 'A worker profile is required.');

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->declineRequest($serviceRequest, $profile, $request->user(), $validated['note'] ?? null);

        return redirect()->route('worker.requests.index')->with('success', 'Request declined.');
    }
}
