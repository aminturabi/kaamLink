<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use App\Services\WorkerDirectoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly WorkerDirectoryService $directory,
    ) {}

    public function __invoke(Request $request): Response
    {
        $locale = app()->getLocale();

        // Popular categories: active categories ordered by how many
        // published workers they actually have. Real counts only.
        $categories = OccupationCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get()
            ->map(fn (OccupationCategory $category) => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $category->localizedName($locale),
                'description' => $category->localizedDescription($locale),
                'icon' => $category->icon,
                'occupations_count' => $category->occupations()->where('is_active', true)->count(),
                'published_workers_count' => $this->directory->countPublishedInCategory($category->id),
            ])
            ->sortByDesc('published_workers_count')
            ->values()
            ->take(8)
            ->all();

        // Popular occupations: active occupations ordered by published
        // workers, featured occupations first within the same count.
        $occupations = Occupation::where('is_active', true)
            ->with('category:id,slug,name_en,name_ur,name_ps')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get()
            ->map(fn (Occupation $occupation) => [
                'id' => $occupation->id,
                'slug' => $occupation->slug,
                'name' => $occupation->localizedName($locale),
                'category' => $occupation->category ? [
                    'id' => $occupation->category->id,
                    'slug' => $occupation->category->slug,
                    'name' => $occupation->category->localizedName($locale),
                ] : null,
                'is_featured' => (bool) $occupation->is_featured,
                'published_workers_count' => $this->directory->countPublishedInOccupation($occupation->id),
            ])
            ->sortByDesc('published_workers_count')
            ->values()
            ->take(8)
            ->all();

        // Featured verified workers: approved + published, best rated first.
        $featuredWorkers = $this->directory->publishedQuery()
            ->orderByDesc('average_rating')
            ->orderByDesc('total_completed_jobs')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (WorkerProfile $worker) => $worker->toPublicArray($locale))
            ->all();

        // Popular service locations: active cities/districts ordered by
        // published workers serving them (including their sub-areas).
        $locations = Location::where('is_active', true)
            ->whereIn('type', ['city', 'district'])
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get()
            ->map(fn (Location $location) => [
                'id' => $location->id,
                'slug' => $location->slug,
                'name' => $location->localizedName($locale),
                'type' => $location->type->value,
                'published_workers_count' => $this->directory->countPublishedInLocation($location->id),
            ])
            ->sortByDesc('published_workers_count')
            ->values()
            ->take(8)
            ->all();

        return Inertia::render('Home', [
            'stats' => [
                'published_workers' => $this->directory->publishedQuery()->count(),
                'categories' => OccupationCategory::where('is_active', true)->count(),
                'occupations' => Occupation::where('is_active', true)->count(),
                'locations' => Location::where('is_active', true)->count(),
            ],
            'categories' => $categories,
            'occupations' => $occupations,
            'featuredWorkers' => $featuredWorkers,
            'locations' => $locations,
            'searchOccupations' => Occupation::where('is_active', true)
                ->orderBy('sort_order')->orderBy('name_en')
                ->get(['id', 'slug', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Occupation $o) => [
                    'id' => $o->id,
                    'slug' => $o->slug,
                    'name' => $o->localizedName($locale),
                ])->all(),
            'searchLocations' => Location::where('is_active', true)
                ->where('type', 'city')
                ->orderBy('sort_order')->orderBy('name_en')
                ->get(['id', 'slug', 'name_en', 'name_ur', 'name_ps'])
                ->map(fn (Location $l) => [
                    'id' => $l->id,
                    'slug' => $l->slug,
                    'name' => $l->localizedName($locale),
                ])->all(),
            'filters' => [
                'q' => trim((string) $request->string('q')),
                'occupation' => trim((string) $request->string('occupation')),
                'location_id' => $request->integer('location_id') ?: null,
            ],
        ]);
    }
}
