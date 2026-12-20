<?php

namespace Tests\Feature\Phase4;

use App\Models\Occupation;
use App\Models\OccupationCategory;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryOccupationBrowsingTest extends TestCase
{
    use CreatesPublishedWorkers;

    public function test_category_index_lists_active_categories_with_real_counts(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical']);
        OccupationCategory::factory()->create(['name_en' => 'Inactive Cat', 'is_active' => false]);
        $occupation = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Electrician']);
        $worker = $this->publishedWorker(['display_name' => 'Category Worker']);
        $this->attachOccupation($worker, $occupation);

        $this->get('/categories')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Categories/Index')
                ->has('categories', 1)
                ->where('categories.0.name', 'Electrical')
                ->where('categories.0.published_workers_count', 1)
                ->where('categories.0.occupations_count', 1)
            )
            ->assertDontSee('Inactive Cat');
    }

    public function test_category_page_lists_only_published_workers_in_that_category(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical', 'slug' => 'electrical']);
        $otherCategory = OccupationCategory::factory()->create(['name_en' => 'Plumbing', 'slug' => 'plumbing']);
        $electrician = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Electrician']);
        $plumber = Occupation::factory()->create(['category_id' => $otherCategory->id, 'name_en' => 'Plumber']);

        $worker = $this->publishedWorker(['display_name' => 'Category Electrician']);
        $this->attachOccupation($worker, $electrician);
        $other = $this->publishedWorker(['display_name' => 'Other Plumber']);
        $this->attachOccupation($other, $plumber);
        $this->draftWorker(['display_name' => 'Hidden Draft']);

        $this->get('/categories/electrical')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Categories/Show')
                ->where('category.name', 'Electrical')
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Category Electrician')
                ->has('occupations', 1)
            )
            ->assertDontSee('Other Plumber')
            ->assertDontSee('Hidden Draft');
    }

    public function test_unknown_or_inactive_category_returns_404(): void
    {
        OccupationCategory::factory()->create(['name_en' => 'Inactive Cat', 'slug' => 'inactive-cat', 'is_active' => false]);

        $this->get('/categories/no-such-category')->assertStatus(404);
        $this->get('/categories/inactive-cat')->assertStatus(404);
    }

    public function test_occupation_page_lists_only_published_workers_with_that_occupation(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical']);
        $electrician = Occupation::factory()->create([
            'category_id' => $category->id,
            'name_en' => 'Electrician',
            'slug' => 'electrician',
        ]);
        $plumber = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Plumber']);

        $worker = $this->publishedWorker(['display_name' => 'Occupation Electrician']);
        $this->attachOccupation($worker, $electrician);
        $other = $this->publishedWorker(['display_name' => 'Occupation Plumber']);
        $this->attachOccupation($other, $plumber);

        $this->get('/occupations/electrician')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Occupations/Show')
                ->where('occupation.name', 'Electrician')
                ->where('occupation.category.name', 'Electrical')
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Occupation Electrician')
            )
            ->assertDontSee('Occupation Plumber');
    }

    public function test_unknown_occupation_returns_404(): void
    {
        $this->get('/occupations/no-such-occupation')->assertStatus(404);
    }
}
