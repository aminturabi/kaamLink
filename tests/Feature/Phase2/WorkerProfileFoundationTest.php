<?php

namespace Tests\Feature\Phase2;

use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkerProfileFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_worker_profile_belongs_to_user_and_prevents_duplicates(): void
    {
        $user = User::factory()->create([
            'phone' => '03009998877',
        ]);
        $user->assignRole('worker');

        $profile = WorkerProfile::create([
            'user_id' => $user->id,
            'display_name' => 'Ustad Tariq',
            'experience_years' => 6,
            'verification_status' => WorkerVerificationStatus::PendingReview,
            'publication_status' => WorkerPublicationStatus::Published,
        ]);

        // Unapproved worker cannot be published.
        $this->assertSame(WorkerPublicationStatus::Draft, $profile->publication_status);
        $this->assertSame($user->id, $profile->user->id);

        $this->expectException(QueryException::class);
        WorkerProfile::create([
            'user_id' => $user->id,
            'display_name' => 'Duplicate Profile',
        ]);
    }

    public function test_worker_supports_multiple_occupations_and_locations_without_leaking_private_fields(): void
    {
        $workerUser = User::factory()->create([
            'phone' => '03115556677',
            'email' => 'private-worker@example.com',
        ]);
        $workerUser->assignRole('worker');

        $profile = WorkerProfile::create([
            'user_id' => $workerUser->id,
            'display_name' => 'Kashif Technical',
            'headline' => 'Residential Electrician & Solar',
            'experience_years' => 5,
            'verification_status' => WorkerVerificationStatus::Approved,
            'publication_status' => WorkerPublicationStatus::Published,
        ]);

        $category = OccupationCategory::create(['name_en' => 'Test Electrical Category']);
        $occ1 = Occupation::create(['category_id' => $category->id, 'name_en' => 'Test Electrician A']);
        $occ2 = Occupation::create(['category_id' => $category->id, 'name_en' => 'Test Solar Installer B']);

        $loc1 = Location::create(['type' => 'city', 'name_en' => 'Test Area North']);
        $loc2 = Location::create(['type' => 'city', 'name_en' => 'Test Area South']);

        $profile->occupations()->attach([
            $occ1->id => ['years_experience' => 5, 'is_primary' => true, 'is_active' => true],
            $occ2->id => ['years_experience' => 2, 'is_primary' => false, 'is_active' => true],
        ]);
        $profile->locations()->attach([
            $loc1->id => ['is_primary' => true, 'is_active' => true],
            $loc2->id => ['is_primary' => false, 'is_active' => true],
        ]);

        $profile->load(['occupations', 'locations']);
        $publicData = $profile->toPublicArray('en');

        $this->assertCount(2, $publicData['occupations']);
        $this->assertCount(2, $publicData['locations']);
        $this->assertArrayNotHasKey('phone', $publicData);
        $this->assertArrayNotHasKey('email', $publicData);
        $this->assertArrayNotHasKey('user_id', $publicData);

        $admin = User::factory()->create();
        $admin->givePermissionTo('workers.verify');

        $this->actingAs($admin)
            ->get('/admin/workers?search=Kashif+Technical')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Workers/Index')
                ->has('workers.data', 1)
                ->missing('workers.data.0.phone')
                ->missing('workers.data.0.email')
                ->where('workers.data.0.display_name', 'Kashif Technical')
            );
    }

    public function test_worker_cannot_approve_their_own_profile(): void
    {
        $workerUser = User::factory()->create();
        $workerUser->givePermissionTo('workers.verify');

        $profile = WorkerProfile::create([
            'user_id' => $workerUser->id,
            'display_name' => 'Self Approver',
        ]);

        $this->assertFalse($workerUser->can('approve', $profile));
    }
}
