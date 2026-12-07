<?php

namespace Database\Factories;

use App\Enums\LocationType;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'type' => LocationType::City,
            'name_en' => fake()->unique()->city(),
            'name_ur' => null,
            'name_ps' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
