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
            // Optional CS2 plugin DB connection details
            $table->string('cs2_db_host')->nullable()->after('image');
            $table->unsignedInteger('cs2_db_port')->nullable()->after('cs2_db_host');
            $table->string('cs2_db_database')->nullable()->after('cs2_db_port');
            $table->string('cs2_db_username')->nullable()->after('cs2_db_database');
            // Store encrypted string (we'll cast in model)
            $table->text('cs2_db_password')->nullable()->after('cs2_db_username');

            // Optional: table names (allow override, default assumed if null)
            $table->string('cs2_tbl_players')->nullable()->after('cs2_db_password');
            $table->string('cs2_tbl_bans')->nullable()->after('cs2_tbl_players');
            $table->string('cs2_tbl_admins')->nullable()->after('cs2_tbl_bans');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn([
                'cs2_db_host', 'cs2_db_port', 'cs2_db_database', 'cs2_db_username', 'cs2_db_password',
                'cs2_tbl_players', 'cs2_tbl_bans', 'cs2_tbl_admins'
            ]);
        });
    }
};

