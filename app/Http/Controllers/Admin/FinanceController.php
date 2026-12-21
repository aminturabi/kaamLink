<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionRuleScope;
use App\Http\Controllers\Controller;
use App\Models\CommissionRule;
use App\Models\Location;
use App\Models\OccupationCategory;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Owner-only financial overview (permission commissions.manage):
 * platform earnings summary from real ledger entries only, plus the
 * commission rules. No fake numbers — every figure is a sum over
 * commission_transactions, and the page shows zeros until a booking
 * completes with a final amount under an active rule.
 */
class FinanceController extends Controller
{
    public function __construct(private readonly CommissionService $commissions) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CommissionRule::class);

        $user = $request->user();

        return Inertia::render('Admin/Finance/Index', [
            'summary' => $this->commissions->platformSummary(),
            'rules' => CommissionRule::with(['category:id,name_en', 'location:id,name_en'])
                ->latest()
                ->get()
                ->map(fn (CommissionRule $r) => $r->toArrayFor($user->preferred_locale ?? null))
                ->values()
                ->all(),
            'scopes' => CommissionRuleScope::values(),
            'categories' => OccupationCategory::orderBy('sort_order')->get(['id', 'name_en'])->all(),
            'locations' => Location::where('is_active', true)->orderBy('sort_order')->get(['id', 'name_en'])->all(),
        ]);
    }
}
