<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('display_name', 160);
            $table->string('headline', 200)->nullable();
            $table->text('bio_en')->nullable();
            $table->text('bio_ur')->nullable();
            $table->text('bio_ps')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->string('profile_photo_path', 255)->nullable();
            $table->string('verification_status', 32)->default('pending_review');
            $table->string('publication_status', 32)->default('draft');
            $table->string('availability_status', 32)->default('available');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->unsignedInteger('total_completed_jobs')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'publication_status', 'availability_status'], 'worker_profiles_status_idx');
        });

        Schema::create('worker_occupations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->foreignId('occupation_id')->constrained('occupations')->restrictOnDelete();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['worker_profile_id', 'occupation_id'], 'worker_occupations_unique');
            $table->index(['occupation_id', 'is_active']);
        });

        Schema::create('worker_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['worker_profile_id', 'location_id'], 'worker_locations_unique');
            $table->index(['location_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_locations');
        Schema::dropIfExists('worker_occupations');
        Schema::dropIfExists('worker_profiles');
    }
};
