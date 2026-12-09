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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_achievements')->default(true)->after('notify_mentions');
            $table->boolean('notify_badges')->default(true)->after('notify_achievements');
            $table->boolean('notify_announcements')->default(true)->after('notify_badges');
            $table->boolean('notify_server_updates')->default(true)->after('notify_announcements');
            $table->boolean('notify_moderation')->default(true)->after('notify_server_updates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'notify_achievements',
                'notify_badges',
                'notify_announcements',
                'notify_server_updates',
                'notify_moderation',
            ]);
        });
    }
};
