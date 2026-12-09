<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'feed_show_posts')) {
                $table->boolean('feed_show_posts')->default(true);
            }
            if (! Schema::hasColumn('users', 'feed_show_topics')) {
                $table->boolean('feed_show_topics')->default(true);
            }
            if (! Schema::hasColumn('users', 'feed_show_statuses')) {
                $table->boolean('feed_show_statuses')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['feed_show_posts', 'feed_show_topics', 'feed_show_statuses'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
