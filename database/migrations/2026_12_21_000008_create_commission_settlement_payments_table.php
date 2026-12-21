<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_settlement_payments', function (Blueprint $table): void {
            $table->id();
            // One row per cash receipt against a settlement (partial or
            // full). The collector (admin who took the cash) and the
            // reference are recorded on every receipt — never just an
            // updated total with no history behind it.
            $table->foreignId('settlement_id')->constrained('commission_settlements')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('collected_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['settlement_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settlement_payments');
    }
};
