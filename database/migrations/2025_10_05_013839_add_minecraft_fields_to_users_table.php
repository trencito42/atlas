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
            $table->string('minecraft_uuid', 36)->nullable()->unique()->after('steam_id');
            $table->string('minecraft_username', 16)->nullable()->after('minecraft_uuid');
            $table->timestamp('minecraft_linked_at')->nullable()->after('minecraft_username');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['minecraft_uuid', 'minecraft_username', 'minecraft_linked_at']);
        });
    }
};
