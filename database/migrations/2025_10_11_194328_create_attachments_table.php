<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            
            // Polymorphic relationship - can attach to topics, posts, messages
            $table->morphs('attachable'); // creates attachable_type and attachable_id
            
            // User who uploaded the file
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // File information
            $table->string('original_filename');
            $table->string('stored_filename');
            $table->string('file_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size'); // in bytes
            $table->string('file_hash', 64); // SHA-256 for duplicate detection
            
            // Security and metadata
            $table->json('metadata')->nullable(); // For image dimensions, video length, etc.
            $table->boolean('is_virus_scanned')->default(false);
            $table->boolean('is_approved')->default(true); // For moderation
            $table->boolean('is_temporary')->default(false); // For draft attachments
            
            // Download tracking
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();
            
            // Soft deletes for file recovery
            $table->softDeletes();
            $table->timestamps();
            
            // Indexes for performance
            // morphs() already indexes attachable_type + attachable_id.
            $table->index(['user_id']);
            $table->index(['file_hash']);
            $table->index(['is_temporary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
