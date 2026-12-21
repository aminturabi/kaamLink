<?php

namespace App\Http\Controllers\Public;

use App\Enums\WorkerAvailabilityStatus;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use App\Services\WorkerDirectoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkersController extends Controller
{
    public function __construct(
        private readonly WorkerDirectoryService $directory,
    ) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:200'],
            'occupation' => ['nullable', 'string', 'max:200'],
            'location_id' => ['nullable', 'integer'],
            'province_id' => ['nullable', 'integer'],
            'district_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'locality_id' => ['nullable', 'integer'],
            'availability' => ['nullable', 'string', 'in:'.implode(',', WorkerAvailabilityStatus::values())],
            'min_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'min_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'verified' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', 'string', 'in:rating,experience,newest'],
        ]);

        $locale = app()->getLocale();

        $workers = $this->directory->applyFilters(
            $this->directory->publishedQuery(),
            $validated,
        )
            ->when(($validated['sort'] ?? 'rating') === 'experience', fn ($q) => $q->orderByDesc('experience_years'))
            ->when(($validated['sort'] ?? 'rating') === 'newest', fn ($q) => $q->orderByDesc('created_at'))
            ->when(($validated['sort'] ?? 'rating') === 'rating', fn ($q) => $q->orderByDesc('average_rating')->orderByDesc('total_completed_jobs'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (WorkerProfile $worker) => $worker->toPublicArray($locale));

        return Inertia::render('Workers/Index', [
            'workers' => $workers,
            'filters' => [
                'q' => $validated['q'] ?? '',
                'category' => $validated['category'] ?? '',
                'occupation' => $validated['occupation'] ?? '',
                'location_id' => $validated['location_id'] ?? null,
                'province_id' => $validated['province_id'] ?? null,
                'district_id' => $validated['district_id'] ?? null,
                'city_id' => $validated['city_id'] ?? null,
                'locality_id' => $validated['locality_id'] ?? null,
                'availability' => $validated['availability'] ?? '',
                'min_rating' => $validated['min_rating'] ?? null,
                'min_experience' => $validated['min_experience'] ?? null,
                'verified' => $validated['verified'] ?? '',
                'sort' => $validated['sort'] ?? 'rating',
            ],
            'categories' => OccupationCategory::where('is_active', true)
                ->orderBy('sort_order')->orderBy('name_en')
                ->get(['id', 'slug', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (OccupationCategory $c) => [
                    'id' => $c->id,
                    'slug' => $c->slug,
                    'name' => $c->localizedName($locale),
                ])->all(),
            'occupations' => Occupation::where('is_active', true)
                ->with('category:id,slug')
                ->orderBy('sort_order')->orderBy('name_en')
                ->get(['id', 'slug', 'category_id', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Occupation $o) => [
                    'id' => $o->id,
                    'slug' => $o->slug,
                    'category_id' => $o->category_id,
                    'name' => $o->localizedName($locale),
                ])->all(),
            'locations' => $this->locationOptions($locale),
            'availabilityStatuses' => WorkerAvailabilityStatus::values(),
        ]);
    }

    public function show(int $worker): Response
    {
        $locale = app()->getLocale();

        // Published scope only: unapproved, unpublished, rejected,
        // suspended, or suspended-account workers return 404 here.
        $profile = $this->directory->publishedQuery()
            ->where('worker_profiles.id', $worker)
            ->firstOrFail();

        $related = $this->directory->publishedQuery()
            ->where('worker_profiles.id', '!=', $profile->id)
            ->whereHas('occupations', fn ($q) => $q->whereIn(
                'occupations.id',
                $profile->occupations->pluck('id')->all(),
            ))
            ->orderByDesc('average_rating')
            ->limit(4)
            ->get()
            ->map(fn (WorkerProfile $relatedWorker) => $relatedWorker->toPublicArray($locale))
            ->all();

        return Inertia::render('Workers/Show', [
            'worker' => $profile->toPublicArray($locale),
            'relatedWorkers' => $related,
            // Phase 7 — visible reviews only (hidden reviews are excluded
            // from the average, count, and this list).
            'reviews' => $profile->reviews()->visible()->with('customer:id,name')->latest()->paginate(10)->withQueryString()->through(fn ($r) => $r->toPublicArray()),
        ]);
    }

    /**
     * Filter options grouped by hierarchy level, active locations only.
     *
     * @return array<string, list<array{id: int, slug: string, name: string, parent_id: int|null}>>
     */
    private function locationOptions(string $locale): array
    {
        $options = [];
        foreach (['province', 'district', 'city', 'locality'] as $type) {
            $options[$type] = Location::where('is_active', true)
                ->where('type', $type)
                ->orderBy('sort_order')->orderBy('name_en')
                ->limit(200)
                ->get(['id', 'slug', 'parent_id', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Location $loc) => [
                    'id' => $loc->id,
                    'slug' => $loc->slug,
                    'name' => $loc->localizedName($locale),
                    'parent_id' => $loc->parent_id,
                ])->all();
        }

        return $options;
    }
}
