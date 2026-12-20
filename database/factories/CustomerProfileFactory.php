<?php

namespace Database\Factories;

use App\Models\CustomerProfile;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerProfile>
 */
class CustomerProfileFactory extends Factory
{
    protected $model = CustomerProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'default_location_id' => Location::factory(),
            'address_notes' => fake()->sentence(),
            'preferred_contact_method' => 'phone',
        ];
    }
}
