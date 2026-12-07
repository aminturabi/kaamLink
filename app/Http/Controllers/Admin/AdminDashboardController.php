<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WorkerPublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $canViewLogs = $user->can('reports.view') || $user->hasRole('super_admin');

        return Inertia::render('Admin/Index', [
            'stats' => [
                'locations_total' => Location::count(),
                'locations_active' => Location::where('is_active', true)->count(),
                'categories_total' => OccupationCategory::count(),
                'occupations_total' => Occupation::count(),
                'workers_total' => WorkerProfile::count(),
                'workers_published' => WorkerProfile::where('publication_status', WorkerPublicationStatus::Published->value)->count(),
            ],
            'recentLogs' => $canViewLogs
                ? AuditLog::with('actor:id,name')
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                    ->map(fn (AuditLog $log) => [
                        'id' => $log->id,
                        'action' => $log->action,
                        'entity_type' => class_basename($log->entity_type),
                        'entity_id' => $log->entity_id,
                        'actor_name' => $log->actor?->name,
                        'created_at' => $log->created_at?->toIso8601String(),
                    ])
                : [],
        ]);
    }
}
