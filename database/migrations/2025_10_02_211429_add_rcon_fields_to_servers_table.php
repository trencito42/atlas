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
        Schema::table('servers', function (Blueprint $table) {
            $table->string('rcon_password')->nullable()->after('game_type');
            $table->integer('rcon_port')->nullable()->after('rcon_password');
            $table->boolean('rcon_enabled')->default(false)->after('rcon_port');
            $table->timestamp('last_rcon_check')->nullable()->after('rcon_enabled');
            $table->string('rcon_status')->nullable()->after('last_rcon_check');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn([
                'rcon_password',
                'rcon_port',
                'rcon_enabled',
                'last_rcon_check',
                'rcon_status',
            ]);
        });
    }
};
