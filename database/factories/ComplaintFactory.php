<?php

namespace Database\Factories;

use App\Enums\ComplaintCategory;
use App\Enums\ComplaintStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Complaint>
 */
class ComplaintFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'filed_by' => User::factory(),
            'category' => fake()->randomElement(ComplaintCategory::values()),
            'description' => fake()->sentence(),
            'status' => ComplaintStatus::Open->value,
            'admin_notes' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ];
    }
}
