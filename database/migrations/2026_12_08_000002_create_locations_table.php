<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->unsignedBigInteger('parent_key')->default(0);
            $table->string('type', 32);
            $table->string('slug', 160)->unique();
            $table->string('name_en', 160);
            $table->string('name_ur', 160)->nullable();
            $table->string('name_ps', 160)->nullable();
            $table->string('normalized_key', 160);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['parent_key', 'normalized_key'], 'locations_parent_normalized_unique');
            $table->index(['parent_id', 'is_active']);
            $table->index(['type', 'is_active']);
            $table->index('name_en');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
