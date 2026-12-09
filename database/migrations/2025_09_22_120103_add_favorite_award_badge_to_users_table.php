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
            $table->unsignedBigInteger('favorite_achievement_id')->nullable()->after('notify_mentions');
            $table->unsignedBigInteger('favorite_badge_id')->nullable()->after('favorite_achievement_id');

            $table->foreign('favorite_achievement_id')->references('id')->on('achievements')->onDelete('set null');
            $table->foreign('favorite_badge_id')->references('id')->on('badges')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['favorite_achievement_id']);
            $table->dropForeign(['favorite_badge_id']);
            $table->dropColumn(['favorite_achievement_id', 'favorite_badge_id']);
        });
    }
};
