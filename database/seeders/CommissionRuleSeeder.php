<?php

namespace Database\Seeders;

use App\Enums\CommissionRuleScope;
use App\Models\CommissionRule;
use Illuminate\Database\Seeder;

/**
 * Phase 8 — Commission & Financial Settlements.
 *
 * Seeds NO active commission percentage. The commission rate is a
 * business decision Amin has not made yet, and it must never be
 * hardcoded or silently defaulted: until the owner creates an active
 * rule in the admin finance area, completing a booking records no
 * commission at all. This placeholder row exists only so the admin
 * finance page shows the unset state explicitly (0%, inactive).
 */
class CommissionRuleSeeder extends Seeder
{
    public function run(): void
    {
        CommissionRule::firstOrCreate(
            ['name' => 'Default (unset — set a percentage before go-live)'],
            [
                'scope' => CommissionRuleScope::Global,
                'occupation_category_id' => null,
                'location_id' => null,
                'percentage' => 0,
                'effective_from' => null,
                'effective_to' => null,
                'is_active' => false,
                'created_by' => null,
            ]
        );
    }
}
