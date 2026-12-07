<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditLog::class);

        $action = trim((string) $request->string('action'));
        $entityType = trim((string) $request->string('entity_type'));

        $logs = AuditLog::query()
            ->with('actor:id,name')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->when($entityType !== '', fn ($q) => $q->where('entity_type', 'like', "%{$entityType}%"))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'entity_type' => class_basename($log->entity_type),
                'entity_id' => $log->entity_id,
                'actor_name' => $log->actor?->name,
                'before_changes' => $log->before_changes,
                'after_changes' => $log->after_changes,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'action' => $action,
                'entity_type' => $entityType,
            ],
        ]);
    }
}
