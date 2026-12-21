<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_settlement_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('settlement_id')->constrained('commission_settlements')->cascadeOnDelete();
            $table->foreignId('commission_transaction_id')->constrained('commission_transactions')->cascadeOnDelete();
            // The part of this transaction's commission_amount that this
            // settlement collects. Receipts are allocated to items in
            // creation order (oldest first) by SettlementService.
            $table->decimal('amount_applied', 12, 2);
            // Cash already allocated to this item by recorded receipts.
            $table->decimal('settled_amount', 12, 2)->default(0);
            $table->timestamps();

            // MySQL index names are limited to 64 characters, so the
            // unique index gets a short explicit name (the generated
            // one would be too long and the migration would fail
            // after creating the table).
            $table->unique(['settlement_id', 'commission_transaction_id'], 'settlement_items_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settlement_items');
    }
};
