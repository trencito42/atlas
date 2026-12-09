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
        Schema::table('groups', function (Blueprint $table) {
            // Add attachment-specific permission fields
            $table->boolean('can_upload_attachments')->default(false);
            $table->boolean('can_download_attachments')->default(true);
            $table->boolean('can_delete_own_attachments')->default(true);
            $table->boolean('can_delete_any_attachments')->default(false);
            
            // File size limits
            $table->unsignedBigInteger('max_attachment_size')->default(5242880); // 5MB default
            $table->unsignedInteger('max_attachments_per_post')->default(5);
            $table->unsignedBigInteger('daily_attachment_quota')->default(52428800); // 50MB daily default
            
            // File type restrictions
            $table->json('allowed_attachment_types')->nullable(); // null means all allowed types
            $table->json('blocked_attachment_types')->nullable(); // additional blocked types
            
            // Special permissions
            $table->boolean('attachments_require_approval')->default(false);
            $table->boolean('can_upload_executable_files')->default(false);
            $table->boolean('bypass_virus_scan')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn([
                'can_upload_attachments',
                'can_download_attachments',
                'can_delete_own_attachments',
                'can_delete_any_attachments',
                'max_attachment_size',
                'max_attachments_per_post',
                'daily_attachment_quota',
                'allowed_attachment_types',
                'blocked_attachment_types',
                'attachments_require_approval',
                'can_upload_executable_files',
                'bypass_virus_scan',
            ]);
        });
    }
};
