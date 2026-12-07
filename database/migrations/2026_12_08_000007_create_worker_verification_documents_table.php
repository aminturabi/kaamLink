<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->text('rejection_reason')->nullable()->after('verification_status');
            $table->text('review_notes')->nullable()->after('rejection_reason');
            $table->timestamp('submitted_at')->nullable()->after('review_notes');
        });

        Schema::create('worker_verification_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_profile_id')->constrained('worker_profiles')->cascadeOnDelete();
            $table->string('document_type', 32);
            $table->string('file_path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('status', 32)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['worker_profile_id', 'status'], 'worker_documents_profile_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_verification_documents');

        Schema::table('worker_profiles', function (Blueprint $table) {
            $table->dropColumn(['rejection_reason', 'review_notes', 'submitted_at']);
        });
    }
};
