<?php

namespace Tests\Feature\Phase4;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\User;
use App\Models\WorkerProfile;

trait CreatesPublishedWorkers
{
    protected function publishedWorker(array $profile = [], ?User $user = null): WorkerProfile
    {
        // Unique phone per worker: the users table has a unique phone
        // constraint, so a hardcoded test phone collides on the second worker.
        $user ??= User::factory()->create([
            'phone' => '0300'.fake()->unique()->numerify('#######'),
            'email' => 'published-worker-'.fake()->unique()->word().'@example.com',
        ]);

        return WorkerProfile::factory()->published()->create(array_merge([
            'user_id' => $user->id,
        ], $profile));
    }

    protected function draftWorker(array $profile = [], ?User $user = null): WorkerProfile
    {
        $user ??= User::factory()->create([
            'phone' => '0301'.fake()->unique()->numerify('#######'),
            'email' => 'draft-worker-'.fake()->unique()->word().'@example.com',
        ]);

        return WorkerProfile::factory()->create(array_merge([
            'user_id' => $user->id,
        ], $profile));
    }

    protected function attachOccupation(WorkerProfile $profile, Occupation $occupation, bool $primary = true): void
    {
        $profile->occupations()->attach($occupation->id, [
            'years_experience' => 5,
            'is_primary' => $primary,
            'is_active' => true,
        ]);
    }

    protected function attachLocation(WorkerProfile $profile, Location $location, bool $primary = true): void
    {
        $profile->locations()->attach($location->id, [
            'is_primary' => $primary,
            'is_active' => true,
        ]);
    }
}
