<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_status_likes')->default(true)->after('notify_status_replies');
            $table->boolean('notify_mentions')->default(true)->after('notify_status_likes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_status_likes', 'notify_mentions']);
        });
    }
};
