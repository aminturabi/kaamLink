<?php

namespace Tests\Feature\Phase4;

use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationAlias;
use App\Models\OccupationCategory;
use App\Models\User;
use App\Models\WorkerProfile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkerDirectoryTest extends TestCase
{
    use CreatesPublishedWorkers;

    private OccupationCategory $category;
    private Occupation $electrician;
    private Occupation $plumber;
    private Location $mardan;
    private Location $peshawar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = OccupationCategory::factory()->create(['name_en' => 'Home Services']);
        $this->electrician = Occupation::factory()->create([
            'category_id' => $this->category->id,
            'name_en' => 'Electrician',
        ]);
        $this->plumber = Occupation::factory()->create([
            'category_id' => $this->category->id,
            'name_en' => 'Plumber',
        ]);
        OccupationAlias::create([
            'occupation_id' => $this->electrician->id,
            'alias_name' => 'Bijli Wala',
            'locale' => 'ur',
        ]);
        $this->mardan = Location::factory()->create(['type' => 'city', 'name_en' => 'Mardan']);
        $this->peshawar = Location::factory()->create(['type' => 'city', 'name_en' => 'Peshawar']);
    }

    private function electricianInMardan(array $profile = [], ?User $user = null): WorkerProfile
    {
        $worker = $this->publishedWorker(array_merge(['display_name' => 'Mardan Electrician'], $profile), $user);
        $this->attachOccupation($worker, $this->electrician);
        $this->attachLocation($worker, $this->mardan);

        return $worker;
    }

    public function test_directory_lists_only_published_workers_and_never_exposes_phone_or_email(): void
    {
        $visibleUser = User::factory()->create([
            'phone' => '03001234567',
            'email' => 'visible-electrician@example.com',
        ]);
        $this->electricianInMardan([], $visibleUser);
        $hiddenUser = User::factory()->create([
            'phone' => '03009876543',
            'email' => 'hidden-pending@example.com',
        ]);
        $this->draftWorker(['display_name' => 'Hidden Pending Worker'], $hiddenUser);

        $response = $this->get('/workers');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Workers/Index')
            ->has('workers.data', 1)
            ->where('workers.data.0.display_name', 'Mardan Electrician')
            ->missing('workers.data.0.phone')
            ->missing('workers.data.0.email')
        );
        $response->assertDontSee('03001234567');
        $response->assertDontSee('03009876543');
        $response->assertDontSee('visible-electrician@example.com');
        $response->assertDontSee('hidden-pending@example.com');
        $response->assertDontSee('Hidden Pending Worker');
    }

    public function test_directory_searches_by_occupation_name(): void
    {
        $this->electricianInMardan();
        $plumberWorker = $this->publishedWorker(['display_name' => 'Peshawar Plumber']);
        $this->attachOccupation($plumberWorker, $this->plumber);
        $this->attachLocation($plumberWorker, $this->peshawar);

        $this->get('/workers?q=Electrician')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Mardan Electrician')
            );
    }

    public function test_directory_searches_by_occupation_alias(): void
    {
        $this->electricianInMardan();

        $this->get('/workers?q=Bijli%20Wala')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Mardan Electrician')
            );
    }

    public function test_directory_searches_by_worker_name_and_bio(): void
    {
        $this->electricianInMardan(['display_name' => 'Ustad Rahim', 'bio_en' => 'Solar panel specialist']);

        $this->get('/workers?q=Rahim')
            ->assertInertia(fn (Assert $page) => $page->has('workers.data', 1));
        $this->get('/workers?q=Solar')
            ->assertInertia(fn (Assert $page) => $page->has('workers.data', 1));
        $this->get('/workers?q=NobodyHere')
            ->assertInertia(fn (Assert $page) => $page->has('workers.data', 0));
    }

    public function test_directory_filters_by_location_category_availability_rating_and_experience(): void
    {
        $this->electricianInMardan(['average_rating' => 4.80, 'experience_years' => 12]);
        $junior = $this->publishedWorker([
            'display_name' => 'Junior Electrician',
            'average_rating' => 3.00,
            'experience_years' => 1,
            'availability_status' => 'busy',
        ]);
        $this->attachOccupation($junior, $this->electrician);
        $this->attachLocation($junior, $this->peshawar);

        // City filter
        $this->get('/workers?city_id='.$this->mardan->id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Mardan Electrician')
            );
        // Occupation filter
        $this->get('/workers?occupation='.$this->plumber->slug)
            ->assertInertia(fn (Assert $page) => $page->has('workers.data', 0));
        // Category filter
        $this->get('/workers?category='.$this->category->slug)
            ->assertInertia(fn (Assert $page) => $page->has('workers.data', 2));
        // Availability filter
        $this->get('/workers?availability=busy')
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Junior Electrician')
            );
        // Minimum rating + experience
        $this->get('/workers?min_rating=4&min_experience=5')
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Mardan Electrician')
            );
    }

    public function test_directory_location_filter_includes_sub_areas(): void
    {
        $province = Location::factory()->create(['type' => 'province', 'name_en' => 'Khyber Pakhtunkhwa']);
        $district = Location::factory()->create(['type' => 'district', 'name_en' => 'Mardan District', 'parent_id' => $province->id]);
        $city = Location::factory()->create(['type' => 'city', 'name_en' => 'Mardan City', 'parent_id' => $district->id]);

        $worker = $this->publishedWorker(['display_name' => 'City Worker']);
        $this->attachOccupation($worker, $this->electrician);
        $this->attachLocation($worker, $city);

        // Filtering by the province must find a worker serving a city inside it.
        $this->get('/workers?province_id='.$province->id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'City Worker')
            );
    }

    public function test_directory_hides_workers_of_suspended_users(): void
    {
        $suspendedUser = User::factory()->create(['status' => 'suspended']);
        $this->publishedWorker(['display_name' => 'Suspended Account Worker'], $suspendedUser);
        $this->electricianInMardan();

        $this->get('/workers')
            ->assertInertia(fn (Assert $page) => $page
                ->has('workers.data', 1)
                ->where('workers.data.0.display_name', 'Mardan Electrician')
            );
    }
}
