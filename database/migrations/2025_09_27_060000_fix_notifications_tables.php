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
        // If the current 'notifications' table is the custom one (without notifiable_type),
        // rename it to 'site_notifications' to avoid colliding with Laravel's built-in table.
        if (Schema::hasTable('notifications') && ! Schema::hasColumn('notifications', 'notifiable_type')) {
            Schema::rename('notifications', 'site_notifications');
        }

        // Ensure built-in Laravel notifications table exists
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        // Optionally, ensure site_notifications has required columns if it exists.
        if (Schema::hasTable('site_notifications')) {
            // You can add column adjustments here if needed.
            // We assume the existing custom schema already has: id, user_id, title, message, type, read_at, timestamps
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left minimal to avoid data loss.
        // If needed, you could rename 'site_notifications' back to 'notifications' only when safe.
    }
};
