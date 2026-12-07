<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOccupationCategoryRequest;
use App\Http\Requests\Admin\UpdateOccupationCategoryRequest;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Services\AuditLogger;
use App\Services\OccupationCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OccupationCategoryController extends Controller
{
    public function __construct(
        private readonly OccupationCatalogService $catalogService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', OccupationCategory::class);

        $search = trim((string) $request->string('search'));
        $status = $request->string('status')->toString();

        $categories = OccupationCategory::query()
            ->withCount('occupations')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ur', 'like', "%{$search}%")
                        ->orWhere('name_ps', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (OccupationCategory $cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name_en' => $cat->name_en,
                'name_ur' => $cat->name_ur,
                'name_ps' => $cat->name_ps,
                'description_en' => $cat->description_en,
                'description_ur' => $cat->description_ur,
                'description_ps' => $cat->description_ps,
                'icon' => $cat->icon,
                'sort_order' => $cat->sort_order,
                'is_active' => $cat->is_active,
                'occupations_count' => $cat->occupations_count,
            ]);

        return Inertia::render('Admin/OccupationCategories/Index', [
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(OccupationCategory $category): Response
    {
        Gate::authorize('view', $category);

        $category->load(['occupations' => fn ($q) => $q->with('aliases')->orderBy('sort_order')->orderBy('name_en')]);

        return Inertia::render('Admin/OccupationCategories/Show', [
            'category' => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name_en' => $category->name_en,
                'name_ur' => $category->name_ur,
                'name_ps' => $category->name_ps,
                'description_en' => $category->description_en,
                'description_ur' => $category->description_ur,
                'description_ps' => $category->description_ps,
                'icon' => $category->icon,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'occupations' => $category->occupations->map(fn (Occupation $occ) => [
                    'id' => $occ->id,
                    'slug' => $occ->slug,
                    'name_en' => $occ->name_en,
                    'name_ur' => $occ->name_ur,
                    'name_ps' => $occ->name_ps,
                    'is_featured' => $occ->is_featured,
                    'is_active' => $occ->is_active,
                    'sort_order' => $occ->sort_order,
                    'aliases' => $occ->aliases->pluck('alias_name')->all(),
                ])->all(),
            ],
        ]);
    }

    public function store(StoreOccupationCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', OccupationCategory::class);

        $this->catalogService->createCategory($request->user(), $request->validated());

        return back()->with('success', __('flash.category_created'));
    }

    public function update(UpdateOccupationCategoryRequest $request, OccupationCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $this->catalogService->updateCategory($request->user(), $category, $request->validated());

        return back()->with('success', __('flash.category_updated'));
    }

    public function toggleActive(Request $request, OccupationCategory $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $before = ['is_active' => $category->is_active];
        $category->update(['is_active' => ! $category->is_active]);

        $this->auditLogger->record(
            $request->user(),
            'occupation_category.toggled',
            OccupationCategory::class,
            $category->id,
            $before,
            ['is_active' => $category->is_active],
        );

        return back()->with('success', __('flash.category_updated'));
    }

    public function destroy(Request $request, OccupationCategory $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->occupations()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('Cannot delete a category that still contains occupations.'),
            ]);
        }

        $before = $category->only(['id', 'slug', 'name_en']);
        $category->delete();

        $this->auditLogger->record(
            $request->user(),
            'occupation_category.deleted',
            OccupationCategory::class,
            $category->id,
            $before,
            null,
        );

        return back()->with('success', __('flash.category_deleted'));
    }
}
