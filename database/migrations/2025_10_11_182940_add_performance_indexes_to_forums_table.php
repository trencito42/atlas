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
        Schema::table('forums', function (Blueprint $table) {
            // Add indexes for common forum queries
            $table->index(['type', 'parent_id', 'sort_order'], 'forums_type_parent_sort_idx');
            $table->index(['parent_id', 'sort_order'], 'forums_parent_sort_idx');
            $table->index(['type'], 'forums_type_idx');
            $table->index(['sort_order'], 'forums_sort_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forums', function (Blueprint $table) {
            $table->dropIndex('forums_type_parent_sort_idx');
            $table->dropIndex('forums_parent_sort_idx');
            $table->dropIndex('forums_type_idx');
            $table->dropIndex('forums_sort_idx');
        });
    }
};
