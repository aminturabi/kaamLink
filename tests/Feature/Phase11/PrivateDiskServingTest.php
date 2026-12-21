<?php

namespace Tests\Feature\Phase11;

use Tests\TestCase;

/**
 * Phase 11 (F1): the `local` disk holds private files — CNIC/verification
 * documents and service-request attachments. It must never serve them
 * over HTTP. With `serve => false` in config/filesystems.php the
 * framework registers no /storage/* route at all, so any such URL 404s
 * instead of leaking a signed-URL surface the app never uses.
 */
class PrivateDiskServingTest extends TestCase
{
    public function test_private_storage_paths_are_not_served(): void
    {
        $this->get('/storage/private/verifications/someone-cnic.jpg')->assertNotFound();
        $this->get('/storage/verifications/someone-cnic.jpg')->assertNotFound();
        $this->get('/storage/request-attachments/photo.jpg')->assertNotFound();
    }

    public function test_storage_upload_endpoint_is_not_registered(): void
    {
        // The framework's signed-URL upload endpoint lives under the
        // same /storage/* prefix; it must not exist either.
        $this->put('/storage/private/verifications/evil.jpg', [])->assertNotFound();
    }
}
