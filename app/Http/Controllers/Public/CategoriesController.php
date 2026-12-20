<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use App\Services\WorkerDirectoryService;
use Inertia\Inertia;
use Inertia\Response;

class CategoriesController extends Controller
{
    public function __construct(
        private readonly WorkerDirectoryService $directory,
    ) {}

    public function index(): Response
    {
        $locale = app()->getLocale();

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
            ->all();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function show(string $category): Response
    {
        $locale = app()->getLocale();

        $categoryModel = OccupationCategory::where('is_active', true)
            ->where('slug', $category)
            ->firstOrFail();

        $workers = $this->directory->publishedQuery()
            ->whereHas('occupations', fn ($q) => $q->where('category_id', $categoryModel->id))
            ->orderByDesc('average_rating')
            ->orderByDesc('total_completed_jobs')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (WorkerProfile $worker) => $worker->toPublicArray($locale));

        $occupations = $categoryModel->occupations()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get()
            ->map(fn ($occupation) => [
                'id' => $occupation->id,
                'slug' => $occupation->slug,
                'name' => $occupation->localizedName($locale),
                'description' => $occupation->localizedDescription($locale),
                'is_featured' => (bool) $occupation->is_featured,
                'published_workers_count' => $this->directory->countPublishedInOccupation($occupation->id),
            ])
            ->all();

        return Inertia::render('Categories/Show', [
            'category' => [
                'id' => $categoryModel->id,
                'slug' => $categoryModel->slug,
                'name' => $categoryModel->localizedName($locale),
                'description' => $categoryModel->localizedDescription($locale),
                'icon' => $categoryModel->icon,
            ],
            'occupations' => $occupations,
            'workers' => $workers,
        ]);
    }
}
