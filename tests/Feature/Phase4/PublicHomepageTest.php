<?php

namespace Tests\Feature\Phase4;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicHomepageTest extends TestCase
{
    use CreatesPublishedWorkers;

    public function test_homepage_renders_with_real_categories_and_featured_workers(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical']);
        $occupation = Occupation::factory()->create([
            'category_id' => $category->id,
            'name_en' => 'Electrician',
            'is_featured' => true,
        ]);
        $worker = $this->publishedWorker(['display_name' => 'Featured Electrician', 'average_rating' => 4.50]);
        $this->attachOccupation($worker, $occupation);

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('categories', 1)
                ->where('categories.0.name', 'Electrical')
                ->where('categories.0.published_workers_count', 1)
                ->has('occupations', 1)
                ->where('occupations.0.name', 'Electrician')
                ->has('featuredWorkers', 1)
                ->where('featuredWorkers.0.display_name', 'Featured Electrician')
                ->where('stats.published_workers', 1)
                ->where('stats.categories', 1)
                ->missing('featuredWorkers.0.phone')
                ->missing('featuredWorkers.0.email')
            );
    }

    public function test_homepage_shows_empty_states_when_nothing_is_published(): void
    {
        OccupationCategory::factory()->create(['name_en' => 'Empty Category']);

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('featuredWorkers', 0)
                ->where('stats.published_workers', 0)
                ->has('categories', 1)
                ->where('categories.0.published_workers_count', 0)
            )
            ->assertSee('No verified workers are published yet');
    }

    public function test_homepage_excludes_unapproved_workers_from_featured(): void
    {
        $this->draftWorker(['display_name' => 'Hidden Draft Worker']);
        $this->publishedWorker(['display_name' => 'Visible Worker']);

        $this->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('featuredWorkers', 1)
                ->where('featuredWorkers.0.display_name', 'Visible Worker')
                ->where('stats.published_workers', 1)
            )
            ->assertDontSee('Hidden Draft Worker');
    }

    public function test_homepage_renders_in_urdu_with_rtl(): void
    {
        $response = $this->withSession(['locale' => 'ur'])->get('/');
        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
    }
}
