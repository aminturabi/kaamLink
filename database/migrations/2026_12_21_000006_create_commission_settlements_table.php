<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_settlements', function (Blueprint $table): void {
            $table->id();
            $table->string('settlement_number')->unique();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            // pending | partially_paid | paid. A settlement groups the
            // commission a worker owes the platform; cash receipts
            // recorded against it move it towards paid.
            $table->string('status')->default('pending');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['worker_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settlements');
    }
};
