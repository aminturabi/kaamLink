<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Phase 12 — this seeder is SAFE to run in production: it creates
     * no test/demo users and no fake data. It only seeds the roles and
     * permissions the app needs to function, plus the explicit UNSET
     * commission state (0%, inactive — no active percentage exists
     * until the owner sets one in the admin finance area).
     *
     * The Laravel scaffold's "Test User" (test@example.com) was removed
     * here: a known-email account must never be created by a production
     * deploy step. The first real admin is created with the interactive
     * CLI command `php artisan kaamlink:create-admin` (see DEPLOYMENT.md).
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        // Phase 8 — seeds an explicit UNSET commission state (0%,
        // inactive). No active percentage exists until the owner sets
        // one; commission is never silently defaulted.
        $this->call(CommissionRuleSeeder::class);
    }
}
