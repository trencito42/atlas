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
        Schema::table('topics', function (Blueprint $table) {
            // Add indexes for common topic queries
            $table->index(['forum_id', 'created_at'], 'topics_forum_created_idx');
            $table->index(['forum_id', 'updated_at'], 'topics_forum_updated_idx');
            $table->index(['user_id'], 'topics_user_idx');
            $table->index(['is_sticky', 'is_locked'], 'topics_sticky_locked_idx');
            $table->index(['created_at'], 'topics_created_idx');
            $table->index(['updated_at'], 'topics_updated_idx');
            $table->index(['views'], 'topics_views_idx');
            $table->index(['last_post_at'], 'topics_last_post_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->dropIndex('topics_forum_created_idx');
            $table->dropIndex('topics_forum_updated_idx');
            $table->dropIndex('topics_user_idx');
            $table->dropIndex('topics_sticky_locked_idx');
            $table->dropIndex('topics_created_idx');
            $table->dropIndex('topics_updated_idx');
            $table->dropIndex('topics_views_idx');
            $table->dropIndex('topics_last_post_idx');
        });
    }
};
