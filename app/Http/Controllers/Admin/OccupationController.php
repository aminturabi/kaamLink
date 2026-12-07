<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOccupationRequest;
use App\Http\Requests\Admin\UpdateOccupationRequest;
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

class OccupationController extends Controller
{
    public function __construct(
        private readonly OccupationCatalogService $catalogService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Occupation::class);

        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id');
        $status = $request->string('status')->toString();
        $featured = $request->string('featured')->toString();

        $occupations = Occupation::query()
            ->with(['category:id,name_en,name_ur,name_ps', 'aliases:id,occupation_id,alias_name'])
            ->withCount('workers')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ur', 'like', "%{$search}%")
                        ->orWhere('name_ps', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('aliases', fn ($aq) => $aq->where('alias_name', 'like', "%{$search}%"));
                });
            })
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($featured === 'featured', fn ($q) => $q->where('is_featured', true))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Occupation $occ) => [
                'id' => $occ->id,
                'category_id' => $occ->category_id,
                'category' => $occ->category ? [
                    'id' => $occ->category->id,
                    'name_en' => $occ->category->name_en,
                    'name_ur' => $occ->category->name_ur,
                    'name_ps' => $occ->category->name_ps,
                ] : null,
                'slug' => $occ->slug,
                'name_en' => $occ->name_en,
                'name_ur' => $occ->name_ur,
                'name_ps' => $occ->name_ps,
                'description_en' => $occ->description_en,
                'description_ur' => $occ->description_ur,
                'description_ps' => $occ->description_ps,
                'is_featured' => $occ->is_featured,
                'is_active' => $occ->is_active,
                'sort_order' => $occ->sort_order,
                'workers_count' => $occ->workers_count,
                'aliases' => $occ->aliases->pluck('alias_name')->all(),
            ]);

        $categories = OccupationCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_ur', 'name_ps']);

        return Inertia::render('Admin/Occupations/Index', [
            'occupations' => $occupations,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'status' => $status,
                'featured' => $featured,
            ],
        ]);
    }

    public function store(StoreOccupationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Occupation::class);

        $validated = $request->validated();
        $aliases = $validated['aliases'] ?? [];
        unset($validated['aliases']);

        $this->catalogService->createOccupation($request->user(), $validated, $aliases);

        return back()->with('success', __('flash.occupation_created'));
    }

    public function update(UpdateOccupationRequest $request, Occupation $occupation): RedirectResponse
    {
        Gate::authorize('update', $occupation);

        $validated = $request->validated();
        $aliases = $validated['aliases'] ?? [];
        unset($validated['aliases']);

        $this->catalogService->updateOccupation($request->user(), $occupation, $validated, $aliases);

        return back()->with('success', __('flash.occupation_updated'));
    }

    public function toggleActive(Request $request, Occupation $occupation): RedirectResponse
    {
        Gate::authorize('update', $occupation);

        $before = ['is_active' => $occupation->is_active];
        $occupation->update(['is_active' => ! $occupation->is_active]);

        $this->auditLogger->record(
            $request->user(),
            'occupation.toggled',
            Occupation::class,
            $occupation->id,
            $before,
            ['is_active' => $occupation->is_active],
        );

        return back()->with('success', __('flash.occupation_updated'));
    }

    public function toggleFeatured(Request $request, Occupation $occupation): RedirectResponse
    {
        Gate::authorize('update', $occupation);

        $before = ['is_featured' => $occupation->is_featured];
        $occupation->update(['is_featured' => ! $occupation->is_featured]);

        $this->auditLogger->record(
            $request->user(),
            'occupation.featured_toggled',
            Occupation::class,
            $occupation->id,
            $before,
            ['is_featured' => $occupation->is_featured],
        );

        return back()->with('success', __('flash.occupation_updated'));
    }

    public function destroy(Request $request, Occupation $occupation): RedirectResponse
    {
        Gate::authorize('delete', $occupation);

        if ($occupation->workers()->exists()) {
            throw ValidationException::withMessages([
                'occupation' => __('Cannot delete an occupation assigned to workers. Deactivate it instead.'),
            ]);
        }

        $before = $occupation->only(['id', 'slug', 'name_en']);
        $occupation->delete();

        $this->auditLogger->record(
            $request->user(),
            'occupation.deleted',
            Occupation::class,
            $occupation->id,
            $before,
            null,
        );

        return back()->with('success', __('flash.occupation_deleted'));
    }
}
