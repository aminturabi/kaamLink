<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    protected $model = ServiceRequest::class;

    public function definition(): array
    {
        return [
            'customer_id' => User::factory(),
            'occupation_id' => Occupation::factory(),
            'location_id' => Location::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'address_summary' => fake()->address(),
            'preferred_date' => now()->addDays(3)->toDateString(),
            'preferred_time_slot' => 'morning',
            'status' => 'open',
        ];
    }
}
