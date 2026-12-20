<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\WorkerProfile;
use App\Services\AuditLogger;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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
        Gate::authorize('viewAny', ServiceRequest::class);

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $requests = ServiceRequest::query()
            ->with(['occupation:id,name_en', 'location:id,name_en', 'customer:id,name', 'preferredWorker:id,display_name'])
            ->when($search !== '', fn ($q) => $q->where(function ($inner) use ($search): void {
                $inner->where('request_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ServiceRequest $r) => [
                'id' => $r->id,
                'request_number' => $r->request_number,
                'title' => $r->title,
                'status' => $r->status->value,
                'customer_name' => $r->customer?->name,
                'occupation_name' => $r->occupation?->name_en,
                'location_name' => $r->location?->name_en,
                'preferred_worker' => $r->preferredWorker?->display_name,
                'preferred_date' => $r->preferred_date?->toDateString(),
                'created_at' => $r->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('Admin/Requests/Index', [
            'requests' => $requests,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => ServiceRequestStatus::values(),
        ]);
    }

    public function show(Request $request, ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $user = $request->user();
        // Admin sees private contact/address only with contacts.view_private;
        // every such view is audit-logged.
        $adminPrivateAccess = $user->can('contacts.view_private');
        if ($adminPrivateAccess) {
            $this->auditLogger->record($user, 'admin.view_private_contact', ServiceRequest::class, $serviceRequest->id, null, [
                'request_number' => $serviceRequest->request_number,
            ]);
        }

        $serviceRequest->load([
            'occupation:id,name_en,name_ur,name_ps',
            'location:id,name_en,name_ur,name_ps',
            'preferredWorker:id,display_name',
            'attachments',
            'bookings.workerProfile:id,display_name',
            'assignments.workerProfile:id,display_name',
        ]);

        $locale = app()->getLocale();

        return Inertia::render('Admin/Requests/Show', [
            'serviceRequest' => $serviceRequest->toArrayFor($user, $locale, $adminPrivateAccess),
            'attachments' => $serviceRequest->attachments->map(fn (ServiceRequestAttachment $a) => $a->toArrayFor())->values()->all(),
            'bookings' => $serviceRequest->bookings->map(fn (\App\Models\Booking $b) => $b->toArrayFor($user, $locale, $adminPrivateAccess))->values()->all(),
            'assignments' => $serviceRequest->assignments->map(fn (\App\Models\BookingAssignment $a) => [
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

    public function assign(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        Gate::authorize('view', $serviceRequest);

        $validated = $request->validate([
            'worker_profile_id' => ['required', 'integer', 'exists:worker_profiles,id'],
        ]);

        $worker = WorkerProfile::findOrFail($validated['worker_profile_id']);
        $this->bookingService->assignWorker($serviceRequest, $worker, $request->user());

        return back()->with('success', 'Worker assigned to the request.');
    }

    public function downloadAttachment(Request $request, ServiceRequest $serviceRequest, ServiceRequestAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $serviceRequest);
        abort_unless($attachment->service_request_id === $serviceRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $this->auditLogger->record($request->user(), 'service_request.attachment_viewed', ServiceRequestAttachment::class, $attachment->id, null, [
            'request_number' => $serviceRequest->request_number,
        ]);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
