<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_topic_replies')->default(true)->after('theme_preference');
            $table->boolean('notify_private_messages')->default(true)->after('notify_topic_replies');
            $table->boolean('notify_status_replies')->default(true)->after('notify_private_messages');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_topic_replies', 'notify_private_messages', 'notify_status_replies']);
        });
    }
};
