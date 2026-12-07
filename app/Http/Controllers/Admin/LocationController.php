<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LocationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Location;
use App\Services\AuditLogger;
use App\Services\LocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function __construct(
        private readonly LocationService $locationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Location::class);

        $search = trim((string) $request->string('search'));
        $type = trim((string) $request->string('type'));
        $status = $request->string('status')->toString();
        $parentId = $request->integer('parent_id');

        $locations = Location::query()
            ->with(['parent:id,parent_id,type,name_en,name_ur,name_ps'])
            ->withCount(['children', 'workers'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ur', 'like', "%{$search}%")
                        ->orWhere('name_ps', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($parentId > 0, fn ($q) => $q->where('parent_id', $parentId))
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Location $loc) => [
                'id' => $loc->id,
                'parent_id' => $loc->parent_id,
                'type' => $loc->type->value,
                'slug' => $loc->slug,
                'name_en' => $loc->name_en,
                'name_ur' => $loc->name_ur,
                'name_ps' => $loc->name_ps,
                'sort_order' => $loc->sort_order,
                'is_active' => $loc->is_active,
                'children_count' => $loc->children_count,
                'workers_count' => $loc->workers_count,
                'hierarchy_path' => $loc->hierarchyPath(),
            ]);

        $parentOptions = Location::query()
            ->where('type', '!=', LocationType::Locality->value)
            ->orderBy('name_en')
            ->get(['id', 'parent_id', 'type', 'name_en', 'name_ur', 'name_ps'])
            ->map(fn (Location $loc) => [
                'id' => $loc->id,
                'type' => $loc->type->value,
                'name_en' => $loc->name_en,
                'name_ur' => $loc->name_ur,
                'name_ps' => $loc->name_ps,
            ]);

        return Inertia::render('Admin/Locations/Index', [
            'locations' => $locations,
            'parentOptions' => $parentOptions,
            'locationTypes' => LocationType::values(),
            'filters' => [
                'search' => $search,
                'type' => $type,
                'status' => $status,
                'parent_id' => $parentId > 0 ? $parentId : null,
            ],
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Location::class);

        $this->locationService->create($request->user(), $request->validated());

        return back()->with('success', __('flash.location_created'));
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        Gate::authorize('update', $location);

        $this->locationService->update($request->user(), $location, $request->validated());

        return back()->with('success', __('flash.location_updated'));
    }

    public function toggleActive(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('update', $location);

        $before = ['is_active' => $location->is_active];
        $location->update(['is_active' => ! $location->is_active]);

        $this->auditLogger->record(
            $request->user(),
            'location.toggled',
            Location::class,
            $location->id,
            $before,
            ['is_active' => $location->is_active],
        );

        return back()->with('success', __('flash.location_updated'));
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize('delete', $location);

        $this->locationService->delete($request->user(), $location);

        return back()->with('success', __('flash.location_deleted'));
    }
}
