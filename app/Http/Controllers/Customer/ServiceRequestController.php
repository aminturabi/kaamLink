<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\WorkerProfile;
use App\Services\AuditLogger;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceRequestController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = trim((string) $request->string('status'));

        $requests = ServiceRequest::forCustomer($user->id)
            ->with(['occupation:id,name_en,name_ur,name_ps', 'location:id,name_en,name_ur,name_ps', 'preferredWorker:id,display_name', 'attachments:id,service_request_id'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ServiceRequest $r) => $r->toArrayFor($user));

        $bookings = \App\Models\Booking::forCustomer($user->id)
            ->with(['occupation:id,name_en,name_ur,name_ps', 'location:id,name_en,name_ur,name_ps', 'workerProfile:id,display_name', 'serviceRequest:id,request_number,title,address_summary'])
            ->latest('created_at')
            ->paginate(15, ['*'], 'bookings_page')
            ->withQueryString()
            ->through(fn (\App\Models\Booking $b) => $b->toArrayFor($user));

        return Inertia::render('Requests/Index', [
            'requests' => $requests,
            'bookings' => $bookings,
            'statusFilter' => $status,
            'statuses' => \App\Enums\ServiceRequestStatus::values(),
        ]);
    }

    public function create(Request $request): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('Requests/Create', [
            'occupations' => Occupation::where('is_active', true)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Occupation $o) => ['id' => $o->id, 'name' => $o->localizedName($locale)])
                ->all(),
            'locations' => Location::where('is_active', true)
                ->orderBy('name_en')
                ->get(['id', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Location $l) => ['id' => $l->id, 'name' => $l->localizedName($locale)])
                ->all(),
            'workers' => WorkerProfile::published()
                ->with(['occupations:id,name_en'])
                ->orderBy('display_name')
                ->get(['id', 'display_name'])
                ->map(fn (WorkerProfile $w) => [
                    'id' => $w->id,
                    'display_name' => $w->display_name,
                    'occupations' => $w->occupations->map(fn (Occupation $o) => ['id' => $o->id, 'name' => $o->localizedName($locale)])->values()->all(),
                ])
                ->all(),
            'timeSlots' => ['morning', 'afternoon', 'evening', 'any'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'occupation_id' => ['required', 'integer', Rule::exists('occupations', 'id')->where('is_active', true)],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'preferred_worker_profile_id' => ['nullable', 'integer', 'exists:worker_profiles,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'address_summary' => ['nullable', 'string', 'max:1000'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_time_slot' => ['nullable', 'string', Rule::in(['morning', 'afternoon', 'evening', 'any'])],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $serviceRequest = $this->bookingService->createRequest(
            $request->user(),
            $validated,
            $request->file('attachments', [])
        );

        return redirect()
            ->route('requests.show', $serviceRequest)
            ->with('success', 'Service request created.');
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
            'bookings.workerProfile:id,display_name',
        ]);

        return Inertia::render('Requests/Show', [
            'serviceRequest' => $serviceRequest->toArrayFor($user),
            'attachments' => $serviceRequest->attachments->map(fn (ServiceRequestAttachment $a) => $a->toArrayFor())->values()->all(),
            'bookings' => $serviceRequest->bookings->map(fn (\App\Models\Booking $b) => $b->toArrayFor($user))->values()->all(),
        ]);
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        Gate::authorize('cancel', $serviceRequest);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->cancelRequest($serviceRequest, $request->user(), $validated['reason'] ?? null);

        return redirect()->route('requests.index')->with('success', 'Service request cancelled.');
    }

    public function downloadAttachment(Request $request, ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment): StreamedResponse
    {
        Gate::authorize('downloadAttachment', $serviceRequest);
        abort_unless($attachment->service_request_id === $serviceRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $this->auditLogger->record($request->user(), 'service_request.attachment_viewed', ServiceRequestAttachment::class, $attachment->id, null, [
            'request_number' => $serviceRequest->request_number,
        ]);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
