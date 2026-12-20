<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Occupation;
use App\Models\WorkerProfile;
use App\Services\WorkerDirectoryService;
use Inertia\Inertia;
use Inertia\Response;

class OccupationsController extends Controller
{
    public function __construct(
        private readonly WorkerDirectoryService $directory,
    ) {}

    public function show(string $occupation): Response
    {
        $locale = app()->getLocale();

        $occupationModel = Occupation::where('is_active', true)
            ->where('slug', $occupation)
            ->with('category:id,slug,name_en,name_ur,name_ps')
            ->firstOrFail();

        $workers = $this->directory->publishedQuery()
            ->whereHas('occupations', fn ($q) => $q->where('occupations.id', $occupationModel->id))
            ->orderByDesc('average_rating')
            ->orderByDesc('total_completed_jobs')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (WorkerProfile $worker) => $worker->toPublicArray($locale));

        return Inertia::render('Occupations/Show', [
            'occupation' => [
                'id' => $occupationModel->id,
                'slug' => $occupationModel->slug,
                'name' => $occupationModel->localizedName($locale),
                'description' => $occupationModel->localizedDescription($locale),
                'is_featured' => (bool) $occupationModel->is_featured,
                'category' => $occupationModel->category ? [
                    'id' => $occupationModel->category->id,
                    'slug' => $occupationModel->category->slug,
                    'name' => $occupationModel->category->localizedName($locale),
                ] : null,
            ],
            'workers' => $workers,
        ]);
    }
}
