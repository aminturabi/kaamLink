<?php

namespace Database\Factories;

use App\Enums\CommissionRuleScope;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CommissionRule>
 */
class CommissionRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Global '.fake()->numberBetween(1, 99).'% rule',
            'scope' => CommissionRuleScope::Global,
            'occupation_category_id' => null,
            'location_id' => null,
            'percentage' => 10,
            'effective_from' => null,
            'effective_to' => null,
            'is_active' => true,
            'created_by' => null,
        ];
    }
}
