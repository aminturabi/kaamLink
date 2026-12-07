<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('name_en', 160);
            $table->string('name_ur', 160)->nullable();
            $table->string('name_ps', 160)->nullable();
            $table->string('normalized_key', 160)->unique();
            $table->text('description_en')->nullable();
            $table->text('description_ur')->nullable();
            $table->text('description_ps')->nullable();
            $table->string('icon', 64)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupation_categories');
    }
};
