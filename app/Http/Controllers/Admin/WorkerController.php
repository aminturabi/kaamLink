<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationDocumentStatus;
use App\Enums\WorkerAvailabilityStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\WorkerProfile;
use App\Models\WorkerVerificationDocument;
use App\Services\AuditLogger;
use App\Services\WorkerVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkerController extends Controller
{
    public function __construct(
        private readonly WorkerVerificationService $verificationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', WorkerProfile::class);

        $search = trim((string) $request->string('search'));
        $verification = trim((string) $request->string('verification_status'));
        $publication = trim((string) $request->string('publication_status'));
        $availability = trim((string) $request->string('availability_status'));

        $workers = WorkerProfile::query()
            ->with([
                'occupations:id,name_en,name_ur,name_ps',
                'locations:id,type,name_en,name_ur,name_ps',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('display_name', 'like', "%{$search}%")
                        ->orWhere('headline', 'like', "%{$search}%");
                });
            })
            ->when($verification !== '', fn ($q) => $q->where('verification_status', $verification))
            ->when($publication !== '', fn ($q) => $q->where('publication_status', $publication))
            ->when($availability !== '', fn ($q) => $q->where('availability_status', $availability))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (WorkerProfile $worker) => [
                'id' => $worker->id,
                'display_name' => $worker->display_name,
                'headline' => $worker->headline,
                'experience_years' => $worker->experience_years,
                'verification_status' => $worker->verification_status->value,
                'publication_status' => $worker->publication_status->value,
                'availability_status' => $worker->availability_status->value,
                'average_rating' => $worker->average_rating,
                'total_completed_jobs' => $worker->total_completed_jobs,
                'occupations' => $worker->occupations->map(fn (Occupation $occ) => [
                    'id' => $occ->id,
                    'name_en' => $occ->name_en,
                    'name_ur' => $occ->name_ur,
                    'name_ps' => $occ->name_ps,
                    'is_primary' => (bool) $occ->pivot->is_primary,
                ])->values()->all(),
                'locations' => $worker->locations->map(fn (Location $loc) => [
                    'id' => $loc->id,
                    'type' => $loc->type->value,
                    'name_en' => $loc->name_en,
                    'name_ur' => $loc->name_ur,
                    'name_ps' => $loc->name_ps,
                    'is_primary' => (bool) $loc->pivot->is_primary,
                ])->values()->all(),
            ]);

        return Inertia::render('Admin/Workers/Index', [
            'workers' => $workers,
            'verificationStatuses' => WorkerVerificationStatus::values(),
            'publicationStatuses' => WorkerPublicationStatus::values(),
            'availabilityStatuses' => WorkerAvailabilityStatus::values(),
            'filters' => [
                'search' => $search,
                'verification_status' => $verification,
                'publication_status' => $publication,
                'availability_status' => $availability,
            ],
        ]);
    }

    public function show(WorkerProfile $worker): Response
    {
        Gate::authorize('view', $worker);

        $worker->load([
            'user:id,name,email,status',
            'occupations:id,name_en,name_ur,name_ps',
            'locations:id,type,name_en,name_ur,name_ps',
            'verificationDocuments.reviewedBy:id,name',
            'approvedBy:id,name',
        ]);

        return Inertia::render('Admin/Workers/Show', [
            'worker' => [
                'id' => $worker->id,
                'display_name' => $worker->display_name,
                'headline' => $worker->headline,
                'bio_en' => $worker->bio_en,
                'bio_ur' => $worker->bio_ur,
                'bio_ps' => $worker->bio_ps,
                'experience_years' => $worker->experience_years,
                'verification_status' => $worker->verification_status->value,
                'publication_status' => $worker->publication_status->value,
                'availability_status' => $worker->availability_status->value,
                'rejection_reason' => $worker->rejection_reason,
                'review_notes' => $worker->review_notes,
                'submitted_at' => $worker->submitted_at?->toIso8601String(),
                'approved_at' => $worker->approved_at?->toIso8601String(),
                'approved_by_name' => $worker->approvedBy?->name,
                'average_rating' => $worker->average_rating,
                'total_completed_jobs' => $worker->total_completed_jobs,
                // Admin detail view: account email only. Phone is never included here;
                // it stays behind the separate contacts.view_private permission.
                'account' => $worker->user ? [
                    'name' => $worker->user->name,
                    'email' => $worker->user->email,
                    'status' => $worker->user->status,
                ] : null,
                'occupations' => $worker->occupations->map(fn (Occupation $occ) => [
                    'id' => $occ->id,
                    'name_en' => $occ->name_en,
                    'name_ur' => $occ->name_ur,
                    'name_ps' => $occ->name_ps,
                    'is_primary' => (bool) $occ->pivot->is_primary,
                ])->values()->all(),
                'locations' => $worker->locations->map(fn (Location $loc) => [
                    'id' => $loc->id,
                    'type' => $loc->type->value,
                    'name_en' => $loc->name_en,
                    'name_ur' => $loc->name_ur,
                    'name_ps' => $loc->name_ps,
                    'is_primary' => (bool) $loc->pivot->is_primary,
                ])->values()->all(),
                'documents' => $worker->verificationDocuments->map(fn (WorkerVerificationDocument $d) => $d->toAdminArray())->all(),
            ],
            'documentStatuses' => VerificationDocumentStatus::values(),
        ]);
    }

    public function approve(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('approve', $worker);
        $this->verificationService->approve($request->user(), $worker);

        return back()->with('success', 'Worker approved.');
    }

    public function reject(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('reject', $worker);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $this->verificationService->reject($request->user(), $worker, $validated['reason']);

        return back()->with('success', 'Worker rejected.');
    }

    public function suspend(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('suspend', $worker);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->verificationService->suspend($request->user(), $worker, $validated['notes'] ?? null);

        return back()->with('success', 'Worker suspended.');
    }

    public function reactivate(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('suspend', $worker);
        $this->verificationService->reactivate($request->user(), $worker);

        return back()->with('success', 'Worker reactivated and returned to review.');
    }

    public function publish(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('publish', $worker);
        $this->verificationService->publish($request->user(), $worker);

        return back()->with('success', 'Worker published.');
    }

    public function unpublish(Request $request, WorkerProfile $worker): RedirectResponse
    {
        Gate::authorize('publish', $worker);
        $this->verificationService->unpublish($request->user(), $worker);

        return back()->with('success', 'Worker unpublished.');
    }

    public function downloadDocument(Request $request, WorkerProfile $worker, WorkerVerificationDocument $document): StreamedResponse
    {
        Gate::authorize('reviewDocuments', $worker);
        abort_unless($document->worker_profile_id === $worker->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        // Every private document access is audited (id and type only).
        $this->auditLogger->record($request->user(), 'worker.document_viewed', WorkerVerificationDocument::class, $document->id, null, [
            'document_type' => $document->document_type?->value,
        ]);

        return Storage::disk('local')->download($document->file_path, $document->original_name ?? 'document');
    }

    public function reviewDocument(Request $request, WorkerProfile $worker, WorkerVerificationDocument $document): RedirectResponse
    {
        Gate::authorize('reviewDocuments', $worker);
        abort_unless($document->worker_profile_id === $worker->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:verified,rejected'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $document->update([
            'status' => $validated['status'],
            'review_notes' => $validated['review_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $this->auditLogger->record($request->user(), 'worker.document_'.$validated['status'], WorkerVerificationDocument::class, $document->id, null, [
            'document_type' => $document->document_type?->value,
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Document review saved.');
    }
}
