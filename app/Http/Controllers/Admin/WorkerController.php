<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WorkerAvailabilityStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkerController extends Controller
{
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
}
