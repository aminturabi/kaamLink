<?php

namespace Tests;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Self-contained tests: every test runs on a fresh migration of the
        // isolated kaamlink_test database (see phpunit.xml) and seeds the
        // roles/permissions the tests rely on (assignRole, givePermissionTo).
        // Previously tests used DatabaseTransactions against whatever database
        // was configured (kaamlink_dev) and assumed roles/permissions were
        // already seeded there, so they were not runnable from a clean state
        // and could touch dev data.
        $this->seed(RolesAndPermissionsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
