<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SettlementStatus;
use App\Http\Controllers\Controller;
use App\Models\CommissionSettlement;
use App\Models\CommissionTransaction;
use App\Models\WorkerProfile;
use App\Services\SettlementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Admins with settlements.record group a worker's unpaid commission
 * into a settlement and record cash receipts against it (partial or
 * full). Every receipt is one row with the collecting admin and a
 * reference; the settlement reaches paid only when fully collected.
 */
class SettlementController extends Controller
{
    public function __construct(private readonly SettlementService $settlements) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CommissionSettlement::class);

        $status = $request->query('status');
        $workerId = (int) $request->query('worker_id', 0);

        $settlements = CommissionSettlement::with(['workerProfile:id,display_name'])
            ->when($status && in_array($status, SettlementStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($workerId > 0, fn ($q) => $q->where('worker_profile_id', $workerId))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (CommissionSettlement $s) => $s->toArrayFor());

        return Inertia::render('Admin/Settlements/Index', [
            'settlements' => $settlements,
            'status' => $status ?? '',
            'statuses' => SettlementStatus::values(),
            'workerId' => $workerId,
            'workers' => WorkerProfile::whereHas('commissionTransactions')->orderBy('display_name')->get(['id', 'display_name'])->all(),
        ]);
    }

    public function show(Request $request, CommissionSettlement $settlement): Response
    {
        Gate::authorize('view', $settlement);

        $settlement->load(['workerProfile:id,display_name', 'items.transaction.booking:id,booking_number', 'payments.collector:id,name']);

        return Inertia::render('Admin/Settlements/Show', [
            'settlement' => $settlement->toArrayFor(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', CommissionSettlement::class);

        $validated = $request->validate([
            'worker_profile_id' => ['required', 'integer', 'exists:worker_profiles,id'],
            'transaction_ids' => ['required', 'array', 'min:1'],
            'transaction_ids.*' => ['integer', 'exists:commission_transactions,id'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->settlements->createSettlement(
                WorkerProfile::findOrFail((int) $validated['worker_profile_id']),
                $request->user(),
                array_map('intval', $validated['transaction_ids']),
                $validated['reference'] ?? null,
                $validated['notes'] ?? null
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Settlement created.');
    }

    public function recordPayment(Request $request, CommissionSettlement $settlement): RedirectResponse
    {
        Gate::authorize('recordPayment', $settlement);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->settlements->recordPayment(
                $settlement,
                $request->user(),
                (float) $validated['amount'],
                $validated['reference'] ?? null,
                $validated['notes'] ?? null
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Cash receipt recorded.');
    }

    /** Unpaid commission entries for one worker, for the create-settlement form. */
    public function unpaid(Request $request, WorkerProfile $worker): Response
    {
        Gate::authorize('viewAny', CommissionSettlement::class);

        $entries = CommissionTransaction::where('worker_profile_id', $worker->id)
            ->unsettled()
            ->with('booking:id,booking_number')
            ->orderBy('created_at')
            ->get()
            ->map(fn (CommissionTransaction $t) => $t->toArrayFor())
            ->values()
            ->all();

        return Inertia::render('Admin/Settlements/Create', [
            'worker' => ['id' => $worker->id, 'display_name' => $worker->display_name],
            'entries' => $entries,
        ]);
    }
}
