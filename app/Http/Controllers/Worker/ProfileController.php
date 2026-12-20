<?php

namespace App\Http\Controllers\Worker;

use App\Enums\VerificationDocumentType;
use App\Enums\WorkerAvailabilityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Worker\StoreWorkerProfileRequest;
use App\Http\Requests\Worker\UploadVerificationDocumentRequest;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\WorkerProfile;
use App\Models\WorkerVerificationDocument;
use App\Services\AuditLogger;
use App\Services\WorkerVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly WorkerVerificationService $verificationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function edit(Request $request): Response
    {
        $profile = $request->user()->workerProfile()
            ->with(['occupations:id,name_en,name_ur,name_ps', 'locations:id,type,name_en,name_ur,name_ps', 'verificationDocuments'])
            ->first();

        return Inertia::render('Worker/Profile/Edit', [
            'profile' => $profile ? $this->profilePayload($profile) : null,
            'occupations' => Occupation::query()->where('is_active', true)
                ->orderBy('name_en')->get(['id', 'category_id', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Occupation $o) => ['id' => $o->id, 'category_id' => $o->category_id, 'name_en' => $o->name_en, 'name_ur' => $o->name_ur, 'name_ps' => $o->name_ps])
                ->all(),
            'locations' => Location::query()->where('is_active', true)
                ->orderBy('name_en')->get(['id', 'parent_id', 'type', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Location $l) => ['id' => $l->id, 'parent_id' => $l->parent_id, 'type' => $l->type->value, 'name_en' => $l->name_en, 'name_ur' => $l->name_ur, 'name_ps' => $l->name_ps])
                ->all(),
            'documentTypes' => VerificationDocumentType::values(),
            'availabilityStatuses' => WorkerAvailabilityStatus::values(),
        ]);
    }

    public function update(StoreWorkerProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $profile = DB::transaction(function () use ($user, $data): WorkerProfile {
            $profile = WorkerProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'display_name' => $data['display_name'],
                    'headline' => $data['headline'] ?? null,
                    'bio_en' => $data['bio_en'] ?? null,
                    'bio_ur' => $data['bio_ur'] ?? null,
                    'bio_ps' => $data['bio_ps'] ?? null,
                    'experience_years' => (int) ($data['experience_years'] ?? 0),
                    'availability_status' => $data['availability_status'] ?? WorkerAvailabilityStatus::Available->value,
                ],
            );

            // Single-primary enforcement: exactly the chosen primary (or the
            // first selected item when none is chosen) is marked primary.
            $occupationIds = array_map('intval', $data['occupation_ids'] ?? []);
            $primaryOccupation = isset($data['primary_occupation_id'])
                ? (int) $data['primary_occupation_id']
                : ($occupationIds[0] ?? null);
            $occupationSync = [];
            foreach ($occupationIds as $occupationId) {
                $occupationSync[$occupationId] = [
                    'years_experience' => isset($data['occupation_years'][$occupationId]) ? (int) $data['occupation_years'][$occupationId] : null,
                    'is_primary' => $occupationId === $primaryOccupation,
                    'is_active' => true,
                ];
            }
            $profile->occupations()->sync($occupationSync);

            $locationIds = array_map('intval', $data['location_ids'] ?? []);
            $primaryLocation = isset($data['primary_location_id'])
                ? (int) $data['primary_location_id']
                : ($locationIds[0] ?? null);
            $locationSync = [];
            foreach ($locationIds as $locationId) {
                $locationSync[$locationId] = [
                    'is_primary' => $locationId === $primaryLocation,
                    'is_active' => true,
                ];
            }
            $profile->locations()->sync($locationSync);

            return $profile;
        });

        $this->auditLogger->record($user, 'worker.profile_updated', WorkerProfile::class, $profile->id, null, [
            'display_name' => $profile->display_name,
            'verification_status' => $profile->verification_status?->value,
        ]);

        return back()->with('success', 'Profile saved.');
    }

    public function uploadDocument(UploadVerificationDocumentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->workerProfile()->firstOrFail();
        Gate::authorize('update', $profile);

        $file = $request->file('document');
        // Private disk only ('local' = storage/app/private). Never the public disk.
        $path = $file->store('verifications/'.$profile->id, 'local');

        $document = WorkerVerificationDocument::create([
            'worker_profile_id' => $profile->id,
            'document_type' => $request->validated()['document_type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'pending',
        ]);

        // Audit metadata contains the document id and type only - never a path or content.
        $this->auditLogger->record($user, 'worker.document_uploaded', WorkerVerificationDocument::class, $document->id, null, [
            'document_type' => $document->document_type?->value,
            'status' => $document->status?->value,
        ]);

        return back()->with('success', 'Verification document uploaded.');
    }

    public function deleteDocument(Request $request, WorkerVerificationDocument $document): RedirectResponse
    {
        $profile = $request->user()->workerProfile()->firstOrFail();

        abort_unless($document->worker_profile_id === $profile->id, 403);
        abort_if($document->status?->value === 'verified', 422);

        Storage::disk('local')->delete($document->file_path);
        $documentId = $document->id;
        $document->delete();

        $this->auditLogger->record($request->user(), 'worker.document_deleted', WorkerVerificationDocument::class, $documentId, null, null);

        return back()->with('success', 'Verification document removed.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $profile = $request->user()->workerProfile()->firstOrFail();
        Gate::authorize('update', $profile);

        $this->verificationService->submitForReview($request->user(), $profile);

        return back()->with('success', 'Profile submitted for review.');
    }

    /**
     * @return array<string, mixed>
     */
    private function profilePayload(WorkerProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'display_name' => $profile->display_name,
            'headline' => $profile->headline,
            'bio_en' => $profile->bio_en,
            'bio_ur' => $profile->bio_ur,
            'bio_ps' => $profile->bio_ps,
            'experience_years' => $profile->experience_years,
            'verification_status' => $profile->verification_status?->value,
            'publication_status' => $profile->publication_status?->value,
            'availability_status' => $profile->availability_status?->value,
            'rejection_reason' => $profile->rejection_reason,
            'submitted_at' => $profile->submitted_at?->toIso8601String(),
            'occupation_ids' => $profile->occupations->pluck('id')->all(),
            'primary_occupation_id' => $profile->occupations->first(fn (Occupation $o) => (bool) $o->pivot->is_primary)?->id,
            'location_ids' => $profile->locations->pluck('id')->all(),
            'primary_location_id' => $profile->locations->first(fn (Location $l) => (bool) $l->pivot->is_primary)?->id,
            'documents' => $profile->verificationDocuments->map(fn (WorkerVerificationDocument $d) => $d->toAdminArray())->all(),
        ];
    }
}
