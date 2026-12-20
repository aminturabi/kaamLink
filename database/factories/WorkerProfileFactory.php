<?php

namespace Database\Factories;

use App\Enums\WorkerAvailabilityStatus;
use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkerProfile>
 */
class WorkerProfileFactory extends Factory
{
    protected $model = WorkerProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'display_name' => fake()->name(),
            'headline' => fake()->jobTitle(),
            'bio_en' => fake()->sentence(),
            'experience_years' => fake()->numberBetween(0, 30),
            'verification_status' => WorkerVerificationStatus::PendingReview,
            'publication_status' => WorkerPublicationStatus::Draft,
            'availability_status' => WorkerAvailabilityStatus::Available,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => WorkerVerificationStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function published(): static
    {
        return $this->approved()->state(fn (array $attributes) => [
            'publication_status' => WorkerPublicationStatus::Published,
        ]);
    }
}
