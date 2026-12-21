<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            // global | category | location | category_location. A rule
            // with a narrower scope wins over a broader one (see
            // CommissionService::activeRuleFor).
            $table->string('scope')->default('global');
            $table->foreignId('occupation_category_id')->nullable()->constrained('occupation_categories')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            // Percentage of the booking's final amount, e.g. 10.00 = 10%.
            // NEVER hardcoded in code: the rate lives only here, and no
            // active rate is seeded — Amin must set the percentage.
            $table->decimal('percentage', 5, 2);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
