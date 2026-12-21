<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionRuleScope;
use App\Http\Controllers\Controller;
use App\Models\CommissionRule;
use App\Services\CommissionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Commission rules are created/updated only by the owner
 * (super_admin). There is no delete: a rule that already priced a
 * booking must stay in history — deactivate it instead. Every
 * change is audit-logged by CommissionService.
 */
class CommissionRuleController extends Controller
{
    public function __construct(private readonly CommissionService $commissions) {}

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', CommissionRule::class);

        $validated = $this->validateRule($request);

        try {
            $this->commissions->saveRule($request->user(), $validated);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Commission rule saved.');
    }

    public function update(Request $request, CommissionRule $rule): RedirectResponse
    {
        Gate::authorize('update', $rule);

        $validated = $this->validateRule($request);

        try {
            $this->commissions->saveRule($request->user(), $validated, $rule);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Commission rule updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRule(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', 'string', 'in:'.implode(',', CommissionRuleScope::values())],
            'occupation_category_id' => ['nullable', 'integer', 'exists:occupation_categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
