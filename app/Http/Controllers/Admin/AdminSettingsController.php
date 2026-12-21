<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionRule;
use App\Models\Location;
use App\Models\OccupationCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phase 9 — Admin settings hub (owner-only, commissions.manage).
 *
 * This page does NOT invent new business settings. It gathers the
 * settings that already exist into one place: commission-rule
 * management (Phase 8, on the Finance page — the commission
 * percentage is still undecided and is set there, never here), and
 * the location / occupation catalogues (Phases 2–3). If Amin
 * decides a new setting later, it gets its own Phase 10+ work.
 */
class AdminSettingsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('viewAny', CommissionRule::class);

        $activeRule = CommissionRule::where('is_active', true)->latest()->first();

        return Inertia::render('Admin/Settings/Index', [
            'commission' => [
                'rules_count' => CommissionRule::count(),
                'active_rule' => $activeRule ? [
                    'name' => $activeRule->name,
                    'scope' => $activeRule->scope->value,
                    'percentage' => $activeRule->percentage,
                ] : null,
            ],
            'catalogue' => [
                'locations_total' => Location::count(),
                'locations_active' => Location::where('is_active', true)->count(),
                'categories_total' => OccupationCategory::count(),
            ],
        ]);
    }
}
