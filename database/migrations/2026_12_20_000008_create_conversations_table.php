<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 — Communication & Notifications.
 *
 * One conversation per booking. Participants are exactly the booking's
 * customer and its currently assigned worker; `worker_profile_id` is
 * kept in step with the booking so a worker who is reassigned away
 * loses access to the conversation (see BookingService::assignWorker).
 * Admins never participate — they can only view for moderation, and
 * that view is audit-logged (see ConversationController::moderate).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('worker_profile_id')->nullable()->constrained('worker_profiles')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
