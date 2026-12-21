<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 7 — admin complaint triage.
 *
 * Admins list, investigate, and resolve/reject complaints. Transitions
 * are server-enforced by ComplaintService (open -> under_review ->
 * resolved|rejected; resolved/rejected terminal). Every transition is
 * audit-logged and notifies the filer and the other participant.
 */
class ComplaintController extends Controller
{
    public function __construct(private readonly ComplaintService $complaints) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Complaint::class);

        $status = $request->query('status');

        $complaints = Complaint::with(['booking:id,booking_number', 'filer:id,name'])
            ->when($status && in_array($status, ComplaintStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Complaint $c) => $c->toArrayFor($request->user()));

        return Inertia::render('Admin/Complaints/Index', [
            'complaints' => $complaints,
            'status' => $status ?? '',
            'statuses' => ComplaintStatus::values(),
        ]);
    }

    public function show(Request $request, Complaint $complaint): Response
    {
        Gate::authorize('view', $complaint);

        return Inertia::render('Admin/Complaints/Show', [
            'complaint' => $complaint->load(['booking:id,booking_number', 'filer:id,name'])->toArrayFor($request->user()),
            'statuses' => ComplaintStatus::values(),
        ]);
    }

    public function transition(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', ComplaintStatus::values())],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->complaints->transitionComplaint($complaint, $request->user(), $validated['status'], $validated['admin_notes'] ?? null);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Complaint updated.');
    }
}
