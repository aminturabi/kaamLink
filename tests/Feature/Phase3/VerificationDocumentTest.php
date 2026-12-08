<?php

namespace Tests\Feature\Phase3;

use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class VerificationDocumentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Storage::fake('local');
    }

    public function test_worker_uploads_document_to_private_storage_and_it_is_reviewable(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');
        $profile = WorkerProfile::factory()->create(['user_id' => $worker->id]);

        $this->actingAs($worker)->post('/worker/profile/documents', [
            'document_type' => 'cnic_front',
            'document' => UploadedFile::fake()->image('cnic.jpg'),
        ])->assertRedirect();

        $document = $profile->verificationDocuments()->firstOrFail();
        $this->assertSame('pending', $document->status->value);
        Storage::disk('local')->assertExists($document->file_path);

        // Public projection must never contain document data.
        $public = $profile->toPublicArray('en');
        $this->assertArrayNotHasKey('documents', $public);
        $this->assertArrayNotHasKey('file_path', $public);

        $admin = User::factory()->create();
        $admin->givePermissionTo('workers.verify');

        $this->actingAs($admin)
            ->patch("/admin/workers/{$profile->id}/documents/{$document->id}/review", [
                'status' => 'verified',
                'review_notes' => 'Readable and valid.',
            ])
            ->assertRedirect();

        $this->assertSame('verified', $document->fresh()->status->value);
        $this->assertSame($admin->id, $document->fresh()->reviewed_by);
    }

    public function test_document_download_requires_authorized_admin_and_is_not_public(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');
        $profile = WorkerProfile::factory()->create(['user_id' => $worker->id]);

        $this->actingAs($worker)->post('/worker/profile/documents', [
            'document_type' => 'certificate',
            'document' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $document = $profile->verificationDocuments()->firstOrFail();

        // The worker themselves cannot use the admin download route.
        $this->actingAs($worker)
            ->get("/admin/workers/{$profile->id}/documents/{$document->id}/download")
            ->assertStatus(403);

        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $this->actingAs($customer)
            ->get("/admin/workers/{$profile->id}/documents/{$document->id}/download")
            ->assertStatus(403);

        $admin = User::factory()->create();
        $admin->givePermissionTo('workers.verify');
        $this->actingAs($admin)
            ->get("/admin/workers/{$profile->id}/documents/{$document->id}/download")
            ->assertOk();
    }

    public function test_invalid_document_type_and_file_are_rejected(): void
    {
        $worker = User::factory()->create();
        $worker->assignRole('worker');
        WorkerProfile::factory()->create(['user_id' => $worker->id]);

        $this->actingAs($worker)
            ->from('/worker/profile')
            ->post('/worker/profile/documents', [
                'document_type' => 'passport_scan',
                'document' => UploadedFile::fake()->create('evil.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors(['document_type', 'document']);
    }
}
