<?php

namespace Tests\Feature\Phase9;

use App\Models\User;
use Tests\Feature\Phase8\CreatesPhase8Data;
use Tests\TestCase;

/** Shared Phase 9 data: everything Phase 8 builds, plus complaints. */
trait CreatesPhase9Data
{
    use CreatesPhase8Data;

    protected function complaintFor($booking, User $filer, string $category = 'other', string $description = 'A problem.'): \App\Models\Complaint
    {
        return app(\App\Services\ComplaintService::class)->fileComplaint($booking, $filer, $category, $description);
    }
}
