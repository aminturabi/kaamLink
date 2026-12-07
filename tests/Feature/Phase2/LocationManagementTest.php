<?php

namespace Tests\Feature\Phase2;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LocationManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_authorized_admin_can_create_hierarchy_and_search_locations(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('locations.manage');

        $this->actingAs($admin)->post('/admin/locations', [
            'type' => 'country',
            'name_en' => 'Test Country Alpha',
            'name_ur' => 'ٹیسٹ ملک',
            'is_active' => true,
        ])->assertRedirect();

        $country = Location::where('name_en', 'Test Country Alpha')->firstOrFail();

        $this->actingAs($admin)->post('/admin/locations', [
            'parent_id' => $country->id,
            'type' => 'city',
            'name_en' => 'Test City Beta',
            'name_ur' => 'ٹیسٹ شہر',
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get('/admin/locations?search=Test+City+Beta')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Locations/Index')
                ->has('locations.data', 1)
                ->where('locations.data.0.name_en', 'Test City Beta')
            );
    }

    public function test_unauthorized_user_cannot_manage_locations(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->get('/admin/locations')->assertStatus(403);
        $this->actingAs($customer)->post('/admin/locations', [
            'type' => 'country',
            'name_en' => 'Forbidden Country',
        ])->assertStatus(403);
    }

    public function test_invalid_parent_child_hierarchy_is_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('locations.manage');

        $city = Location::create([
            'type' => 'city',
            'name_en' => 'Parent City Sample',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from('/admin/locations')
            ->post('/admin/locations', [
                'parent_id' => $city->id,
                'type' => 'province',
                'name_en' => 'Invalid Child Province',
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_duplicate_locations_at_same_hierarchy_level_are_prevented(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('locations.manage');

        $this->actingAs($admin)->post('/admin/locations', [
            'type' => 'province',
            'name_en' => 'Sample Province One',
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($admin)
            ->from('/admin/locations')
            ->post('/admin/locations', [
                'type' => 'province',
                'name_en' => '  sample   province one ',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('name_en');
    }
}
