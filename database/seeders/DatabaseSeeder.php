<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Phase 8 — seeds an explicit UNSET commission state (0%,
        // inactive). No active percentage exists until the owner sets
        // one; commission is never silently defaulted.
        $this->call(CommissionRuleSeeder::class);
    }
}
