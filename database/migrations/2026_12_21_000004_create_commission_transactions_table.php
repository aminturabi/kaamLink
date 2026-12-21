<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_transactions', function (Blueprint $table): void {
            $table->id();
            // One commission entry and at most one reversal entry per
            // booking, enforced by the database as well as by
            // CommissionService (a second completion can never create
            // a second commission record).
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->foreignId('commission_rule_id')->nullable()->constrained('commission_rules')->nullOnDelete();
            $table->string('entry_type')->default('commission'); // commission | reversal
            // Snapshot of the amounts at completion time: the rule's
            // percentage can change later, but history never changes.
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('commission_rate', 5, 2)->nullable();
            // Signed: positive for a commission, negative for a reversal.
            $table->decimal('commission_amount', 12, 2);
            $table->decimal('worker_amount', 12, 2);
            // Cash commission already collected from the worker for this
            // entry via settlements (commission entries only).
            $table->decimal('settled_amount', 12, 2)->default(0);
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('commission_transactions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'entry_type']);
            $table->index(['worker_profile_id', 'entry_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_transactions');
    }
};
