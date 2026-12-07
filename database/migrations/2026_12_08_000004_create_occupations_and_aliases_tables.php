<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('occupation_categories')->restrictOnDelete();
            $table->string('slug', 160)->unique();
            $table->string('name_en', 160);
            $table->string('name_ur', 160)->nullable();
            $table->string('name_ps', 160)->nullable();
            $table->string('normalized_key', 160)->unique();
            $table->text('description_en')->nullable();
            $table->text('description_ur')->nullable();
            $table->text('description_ps')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_active', 'sort_order']);
            $table->index(['is_featured', 'is_active']);
            $table->index('name_en');
        });

        Schema::create('occupation_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occupation_id')->constrained('occupations')->cascadeOnDelete();
            $table->string('alias_name', 160);
            $table->string('normalized_alias', 160);
            $table->string('locale', 5)->default('en');
            $table->timestamps();

            $table->unique(['occupation_id', 'normalized_alias'], 'occupation_aliases_occ_norm_unique');
            $table->index('normalized_alias');
            $table->index('alias_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupation_aliases');
        Schema::dropIfExists('occupations');
    }
};
