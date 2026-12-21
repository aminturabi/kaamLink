<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            // One review per booking, enforced by the database as well as
            // by ReviewService (a second review attempt is rejected).
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            // The worker may reply once to a review of their own work.
            $table->text('worker_reply')->nullable();
            $table->timestamp('worker_reply_at')->nullable();
            // Hidden by admin moderation: excluded from the public average,
            // count, and profile display.
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->index(['worker_profile_id', 'is_hidden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
