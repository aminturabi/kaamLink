<?php

namespace Tests\Feature\Phase2;

use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OccupationCatalogTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_admin_can_create_category_and_occupation_with_aliases_and_search_by_alias(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('occupations.manage');

        $this->actingAs($admin)->post('/admin/occupation-categories', [
            'name_en' => 'Sample Technical Trades',
            'name_ur' => 'تکنیکی خدمات',
            'sort_order' => 1,
            'is_active' => true,
        ])->assertRedirect();

        $category = OccupationCategory::where('name_en', 'Sample Technical Trades')->firstOrFail();

        $this->actingAs($admin)->post('/admin/occupations', [
            'category_id' => $category->id,
            'name_en' => 'Sample Wire Technician',
            'name_ur' => 'وائر ٹیکنیشن',
            'aliases' => ['Bijli Mistri', 'House Wirer'],
            'is_featured' => true,
            'is_active' => true,
        ])->assertRedirect();

        $occupation = Occupation::where('name_en', 'Sample Wire Technician')->firstOrFail();
        $this->assertSame($category->id, $occupation->category_id);

        $this->actingAs($admin)
            ->get('/admin/occupations?search=Bijli+Mistri')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Occupations/Index')
                ->has('occupations.data', 1)
                ->where('occupations.data.0.name_en', 'Sample Wire Technician')
            );
    }

    public function test_duplicate_categories_and_occupations_are_prevented(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo('occupations.manage');

        $this->actingAs($admin)->post('/admin/occupation-categories', [
            'name_en' => 'Unique Category Alpha',
        ])->assertRedirect();

        $this->actingAs($admin)
            ->from('/admin/occupation-categories')
            ->post('/admin/occupation-categories', [
                'name_en' => 'unique   category alpha',
            ])
            ->assertSessionHasErrors('name_en');

        $category = OccupationCategory::where('name_en', 'Unique Category Alpha')->firstOrFail();

        $this->actingAs($admin)->post('/admin/occupations', [
            'category_id' => $category->id,
            'name_en' => 'Unique Occupation Beta',
        ])->assertRedirect();

        $this->actingAs($admin)
            ->from('/admin/occupations')
            ->post('/admin/occupations', [
                'category_id' => $category->id,
                'name_en' => '  UNIQUE occupation BETA ',
            ])
            ->assertSessionHasErrors('name_en');
    }

    public function test_unauthorized_user_cannot_manage_occupations(): void
    {
        $workerUser = User::factory()->create();
        $workerUser->assignRole('worker');

        $this->actingAs($workerUser)->get('/admin/occupation-categories')->assertStatus(403);
        $this->actingAs($workerUser)->get('/admin/occupations')->assertStatus(403);
        $this->actingAs($workerUser)->post('/admin/occupation-categories', [
            'name_en' => 'Unauthorized Category',
        ])->assertStatus(403);
    }
}
