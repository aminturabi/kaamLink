<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Carbon\Carbon;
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
        // Phase 9 — filter by the actor who performed the action
        // (name or email search) and by date range.
        $actor = trim((string) $request->string('actor'));
        $from = $this->parseDate($request->query('from'));
        $to = $this->parseDate($request->query('to'));

        $logs = AuditLog::query()
            ->with('actor:id,name')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->when($entityType !== '', fn ($q) => $q->where('entity_type', 'like', "%{$entityType}%"))
            ->when($actor !== '', fn ($q) => $q->whereHas('actor', function ($inner) use ($actor): void {
                $inner->where('name', 'like', "%{$actor}%")
                    ->orWhere('email', 'like', "%{$actor}%");
            }))
            ->when($from !== null, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('created_at', '<=', $to))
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
                'actor' => $actor,
                'from' => $from ?? '',
                'to' => $to ?? '',
            ],
        ]);
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
