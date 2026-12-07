<?php

namespace Database\Factories;

use App\Models\Occupation;
use App\Models\OccupationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Occupation>
 */
class OccupationFactory extends Factory
{
    protected $model = Occupation::class;

    public function definition(): array
    {
        return [
            'category_id' => OccupationCategory::factory(),
            'name_en' => fake()->unique()->jobTitle(),
            'name_ur' => null,
            'name_ps' => null,
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
