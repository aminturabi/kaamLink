<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('occupation_id')->constrained('occupations')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('preferred_worker_profile_id')->nullable()->constrained('worker_profiles')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description');
            // Exact address: private. Visible only to the customer, the
            // assigned/accepted worker, and permission-gated admin.
            $table->text('address_summary')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('preferred_time_slot', 50)->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['occupation_id', 'location_id', 'status']);
            $table->index(['preferred_worker_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
