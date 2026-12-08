<?php

namespace Tests\Feature\Phase3;

use App\Enums\WorkerVerificationStatus;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkerOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_worker_can_create_profile_with_single_primary_occupation_and_location(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');

        $occA = Occupation::factory()->create();
        $occB = Occupation::factory()->create();
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();

        $this->actingAs($worker)->put('/worker/profile', [
            'display_name' => 'Test Worker One',
            'headline' => 'General Technician',
            'experience_years' => 4,
            'occupation_ids' => [$occA->id, $occB->id],
            'primary_occupation_id' => $occB->id,
            'location_ids' => [$locA->id, $locB->id],
            'primary_location_id' => $locA->id,
        ])->assertRedirect();

        $profile = $worker->workerProfile()->with(['occupations', 'locations'])->firstOrFail();

        $this->assertCount(2, $profile->occupations);
        $this->assertSame(
            [$occB->id],
            $profile->occupations->filter(fn ($o) => (bool) $o->pivot->is_primary)->pluck('id')->all(),
        );
        $this->assertCount(2, $profile->locations);
        $this->assertSame(
            [$locA->id],
            $profile->locations->filter(fn ($l) => (bool) $l->pivot->is_primary)->pluck('id')->all(),
        );
    }

    public function test_primary_must_be_among_selected_items(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');
        $occA = Occupation::factory()->create();
        $occB = Occupation::factory()->create();

        $this->actingAs($worker)
            ->from('/worker/profile')
            ->put('/worker/profile', [
                'display_name' => 'Test Worker Two',
                'occupation_ids' => [$occA->id],
                'primary_occupation_id' => $occB->id,
            ])
            ->assertSessionHasErrors('primary_occupation_id');
    }

    public function test_customer_cannot_access_worker_profile_area(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->get('/worker/profile')->assertStatus(403);
        $this->actingAs($customer)->put('/worker/profile', ['display_name' => 'Nope'])->assertStatus(403);
    }

    public function test_worker_can_submit_profile_for_review(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');

        $this->actingAs($worker)->put('/worker/profile', [
            'display_name' => 'Test Worker Three',
        ])->assertRedirect();

        $this->actingAs($worker)->post('/worker/profile/submit')->assertRedirect();

        $profile = $worker->workerProfile()->firstOrFail();
        $this->assertSame(WorkerVerificationStatus::PendingReview, $profile->verification_status);
        $this->assertNotNull($profile->submitted_at);
    }

    public function test_registration_can_create_a_worker_account_but_never_an_admin(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Worker',
            'email' => 'new-worker-phase3@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'worker',
        ]);
        $response->assertRedirect();

        $user = User::where('email', 'new-worker-phase3@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('worker'));
        $this->assertFalse($user->hasRole('super_admin'));
    }

    public function test_registration_rejects_privileged_role_selection(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky-phase3@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'super_admin',
        ])->assertSessionHasErrors('role');
    }
}
