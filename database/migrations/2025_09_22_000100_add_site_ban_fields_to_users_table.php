<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('site_banned_at')->nullable()->after('last_seen');
            $table->timestamp('site_banned_until')->nullable()->after('site_banned_at');
            $table->string('site_ban_reason')->nullable()->after('site_banned_until');
            $table->unsignedBigInteger('site_banned_by')->nullable()->after('site_ban_reason');

            $table->foreign('site_banned_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'site_banned_by')) {
                $table->dropForeign(['site_banned_by']);
            }
            $table->dropColumn(['site_banned_at', 'site_banned_until', 'site_ban_reason', 'site_banned_by']);
        });
    }
};
