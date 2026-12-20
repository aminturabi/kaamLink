<?php

namespace Tests\Feature\Phase5;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Tests\Feature\Phase4\CreatesPublishedWorkers;

trait CreatesPhase5Data
{
    use CreatesPublishedWorkers;

    protected OccupationCategory $category;
    protected Occupation $electrician;
    protected Occupation $plumber;
    protected Location $mardan;
    protected Location $peshawar;

    protected function setUpPhase5Catalog(): void
    {
        $this->category = OccupationCategory::factory()->create(['name_en' => 'Home Services']);
        $this->electrician = Occupation::factory()->create([
            'category_id' => $this->category->id,
            'name_en' => 'Electrician',
        ]);
        $this->plumber = Occupation::factory()->create([
            'category_id' => $this->category->id,
            'name_en' => 'Plumber',
        ]);
        $this->mardan = Location::factory()->create(['type' => 'city', 'name_en' => 'Mardan']);
        $this->peshawar = Location::factory()->create(['type' => 'city', 'name_en' => 'Peshawar']);
    }

    protected function customer(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'phone' => '0302'.fake()->unique()->numerify('#######'),
            'email' => 'customer-'.fake()->unique()->word().'@example.com',
        ], $attributes));
        $user->assignRole('customer');

        return $user;
    }

    protected function workerUser(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'phone' => '0303'.fake()->unique()->numerify('#######'),
            'email' => 'worker-user-'.fake()->unique()->word().'@example.com',
        ], $attributes));
        $user->assignRole('worker');

        return $user;
    }

    protected function adminUser(): User
    {
        $user = User::factory()->create([
            'phone' => '0304'.fake()->unique()->numerify('#######'),
            'email' => 'admin-'.fake()->unique()->word().'@example.com',
        ]);
        $user->assignRole('super_admin');

        return $user;
    }

    protected function publishedElectricianInMardan(?User $user = null): WorkerProfile
    {
        $worker = $this->publishedWorker(['display_name' => 'Mardan Electrician'], $user ?? $this->workerUser());
        $this->attachOccupation($worker, $this->electrician);
        $this->attachLocation($worker, $this->mardan);

        return $worker;
    }

    protected function openRequest(User $customer, array $overrides = []): ServiceRequest
    {
        return ServiceRequest::factory()->create(array_merge([
            'customer_id' => $customer->id,
            'occupation_id' => $this->electrician->id,
            'location_id' => $this->mardan->id,
            'preferred_worker_profile_id' => null,
            'status' => 'open',
        ], $overrides));
    }

    protected function requestPayload(array $overrides = []): array
    {
        return array_merge([
            'occupation_id' => $this->electrician->id,
            'location_id' => $this->mardan->id,
            'title' => 'Fix the main switch',
            'description' => 'The main switch trips every evening.',
            'address_summary' => 'House 12, Street 3, Mardan',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'preferred_time_slot' => 'morning',
        ], $overrides);
    }
}
