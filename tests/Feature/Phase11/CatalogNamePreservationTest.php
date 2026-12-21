<?php

namespace Tests\Feature\Phase11;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Services\LocationService;
use App\Services\OccupationCatalogService;
use Tests\TestCase;

/**
 * Phase 11 (F7): catalog updates wiped name_ur / name_ps to null when
 * the key was absent from the payload — an admin editing only the
 * English name silently destroyed the Urdu and Pashto names. Updates
 * must preserve the existing translation unless the caller explicitly
 * sends a new value (or an explicit empty value to clear it).
 */
class CatalogNamePreservationTest extends TestCase
{
    public function test_location_update_preserves_translations_when_keys_absent(): void
    {
        $admin = $this->adminUserWithPermission();
        $location = Location::factory()->create([
            'name_en' => 'Mardan',
            'name_ur' => 'مردان',
            'name_ps' => 'مردان',
        ]);

        $updated = app(LocationService::class)->update($admin, $location, [
            'type' => 'city',
            'name_en' => 'Mardan City',
        ]);

        $this->assertSame('Mardan City', $updated->name_en);
        $this->assertSame('مردان', $updated->name_ur);
        $this->assertSame('مردان', $updated->name_ps);
    }

    public function test_location_update_accepts_an_explicit_new_translation(): void
    {
        $admin = $this->adminUserWithPermission();
        $location = Location::factory()->create([
            'name_en' => 'Mardan',
            'name_ur' => 'مردان',
            'name_ps' => 'مردان',
        ]);

        $updated = app(LocationService::class)->update($admin, $location, [
            'type' => 'city',
            'name_en' => 'Mardan',
            'name_ur' => 'مردان شہر',
        ]);

        $this->assertSame('مردان شہر', $updated->name_ur);
        $this->assertSame('مردان', $updated->name_ps);
    }

    public function test_category_update_preserves_translations_when_keys_absent(): void
    {
        $admin = $this->adminUserWithPermission();
        $category = OccupationCategory::factory()->create([
            'name_en' => 'Home Services',
            'name_ur' => 'گھریلو خدمات',
            'name_ps' => 'کورني خدمتونه',
        ]);

        $updated = app(OccupationCatalogService::class)->updateCategory($admin, $category, [
            'name_en' => 'Home & Garden',
        ]);

        $this->assertSame('Home & Garden', $updated->name_en);
        $this->assertSame('گھریلو خدمات', $updated->name_ur);
        $this->assertSame('کورني خدمتونه', $updated->name_ps);
    }

    public function test_occupation_update_preserves_translations_when_keys_absent(): void
    {
        $admin = $this->adminUserWithPermission();
        $category = OccupationCategory::factory()->create(['name_en' => 'Home Services']);
        $occupation = Occupation::factory()->create([
            'category_id' => $category->id,
            'name_en' => 'Electrician',
            'name_ur' => 'بجلی کا مستری',
            'name_ps' => 'برېښنا جوړونکی',
        ]);

        $updated = app(OccupationCatalogService::class)->updateOccupation($admin, $occupation, [
            'category_id' => $category->id,
            'name_en' => 'Master Electrician',
        ]);

        $this->assertSame('Master Electrician', $updated->name_en);
        $this->assertSame('بجلی کا مستری', $updated->name_ur);
        $this->assertSame('برېښنا جوړونکی', $updated->name_ps);
    }

    private function adminUserWithPermission(): \App\Models\User
    {
        $user = \App\Models\User::factory()->create([
            'phone' => '0304'.fake()->unique()->numerify('#######'),
            'email' => 'admin-'.fake()->unique()->word().'@example.com',
        ]);
        $user->assignRole('super_admin');

        return $user;
    }
}
