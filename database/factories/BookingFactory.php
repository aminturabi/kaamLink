<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'service_request_id' => ServiceRequest::factory(),
            'customer_id' => User::factory(),
            'worker_profile_id' => WorkerProfile::factory(),
            'occupation_id' => Occupation::factory(),
            'location_id' => Location::factory(),
            'scheduled_at' => now()->addDays(3),
            'status' => 'pending',
        ];
    }
}
