<?php

namespace Tests\Feature\Phase4;

use App\Enums\WorkerPublicationStatus;
use App\Enums\WorkerVerificationStatus;
use App\Models\Location;
use App\Models\Occupation;
use App\Models\OccupationCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkerProfilePageTest extends TestCase
{
    use CreatesPublishedWorkers;

    public function test_published_worker_profile_shows_public_details_only(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical']);
        $occupation = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Electrician']);
        $location = Location::factory()->create(['type' => 'city', 'name_en' => 'Mardan']);

        $worker = $this->publishedWorker([
            'display_name' => 'Public Electrician',
            'headline' => 'Home wiring expert',
            'bio_en' => 'Ten years of house wiring work.',
            'experience_years' => 10,
            'average_rating' => 4.50,
            'total_completed_jobs' => 23,
        ], User::factory()->create([
            'phone' => '03001234567',
            'email' => 'published-worker-private@example.com',
        ]));
        $this->attachOccupation($worker, $occupation);
        $this->attachLocation($worker, $location);

        $response = $this->get('/workers/'.$worker->id);
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Workers/Show')
            ->where('worker.display_name', 'Public Electrician')
            ->where('worker.headline', 'Home wiring expert')
            ->where('worker.experience_years', 10)
            ->where('worker.total_completed_jobs', 23)
            ->has('worker.occupations', 1)
            ->has('worker.locations', 1)
            ->missing('worker.phone')
            ->missing('worker.email')
        );
        $response->assertDontSee('03001234567');
        $response->assertDontSee('published-worker');
    }

    public function test_unapproved_unpublished_and_rejected_workers_return_404(): void
    {
        $pending = $this->draftWorker(['display_name' => 'Pending Worker']);
        $this->get('/workers/'.$pending->id)->assertStatus(404);

        $rejected = $this->draftWorker([
            'display_name' => 'Rejected Worker',
            'verification_status' => WorkerVerificationStatus::Rejected,
        ]);
        $this->get('/workers/'.$rejected->id)->assertStatus(404);

        $unpublished = $this->publishedWorker(['display_name' => 'Unpublished Worker']);
        $unpublished->update(['publication_status' => WorkerPublicationStatus::Draft]);
        $this->get('/workers/'.$unpublished->id)->assertStatus(404);

        $suspended = $this->publishedWorker(['display_name' => 'Suspended Worker']);
        $suspended->update(['verification_status' => WorkerVerificationStatus::Suspended]);
        $this->get('/workers/'.$suspended->id)->assertStatus(404);
    }

    public function test_worker_of_suspended_user_returns_404(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);
        $worker = $this->publishedWorker(['display_name' => 'Suspended Account'], $user);

        $this->get('/workers/'.$worker->id)->assertStatus(404);
    }

    public function test_profile_shows_related_workers_sharing_an_occupation(): void
    {
        $category = OccupationCategory::factory()->create(['name_en' => 'Electrical']);
        $occupation = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Electrician']);

        $main = $this->publishedWorker(['display_name' => 'Main Electrician']);
        $this->attachOccupation($main, $occupation);

        $related = $this->publishedWorker(['display_name' => 'Related Electrician']);
        $this->attachOccupation($related, $occupation);

        $other = Occupation::factory()->create(['category_id' => $category->id, 'name_en' => 'Plumber']);
        $unrelated = $this->publishedWorker(['display_name' => 'Unrelated Plumber']);
        $this->attachOccupation($unrelated, $other);

        $this->get('/workers/'.$main->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->has('relatedWorkers', 1)
                ->where('relatedWorkers.0.display_name', 'Related Electrician')
            );
    }

    public function test_unknown_worker_returns_404(): void
    {
        $this->get('/workers/999999')->assertStatus(404);
    }
}
