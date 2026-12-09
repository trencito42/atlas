<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_private')->default(false);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->json('permissions')->nullable(); // e.g. ["view:group:Supporter", "send:perm:send_chat"]
            $table->timestamps();
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('chat_room_id')->nullable()->after('user_id')->constrained('chat_rooms')->nullOnDelete();
            $table->index('chat_room_id');
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chat_room_id');
        });
        Schema::dropIfExists('chat_rooms');
    }
};
