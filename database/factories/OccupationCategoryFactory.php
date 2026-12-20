<?php

namespace Database\Factories;

use App\Models\OccupationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OccupationCategory>
 */
class OccupationCategoryFactory extends Factory
{
    protected $model = OccupationCategory::class;

    public function definition(): array
    {
        return [
            'name_en' => fake()->unique()->words(2, true),
            'name_ur' => null,
            'name_ps' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
