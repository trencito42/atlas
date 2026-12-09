<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('servers', 'sb_db_host')) {
            Schema::table('servers', function (Blueprint $table) {
                // Add per-server SourceBans fields
                $table->string('sb_db_host')->nullable()->after('image');
                $table->unsignedInteger('sb_db_port')->nullable()->after('sb_db_host');
                $table->string('sb_db_database')->nullable()->after('sb_db_port');
                $table->string('sb_db_username')->nullable()->after('sb_db_database');
                $table->string('sb_db_password')->nullable()->after('sb_db_username');
                $table->string('sb_db_prefix')->nullable()->after('sb_db_password'); // e.g., sb_
                $table->unsignedInteger('sb_sid')->nullable()->after('sb_db_prefix'); // SourceBans server id
            });
        }

        Schema::table('servers', function (Blueprint $table) {
            // Drop old CS2 plugin fields and previous sourcebans_sid column
            $drops = [
                'cs2_db_host', 'cs2_db_port', 'cs2_db_database', 'cs2_db_username', 'cs2_db_password',
                'cs2_tbl_players', 'cs2_tbl_bans', 'cs2_tbl_admins', 'sourcebans_sid',
            ];
            foreach ($drops as $col) {
                if (Schema::hasColumn('servers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            // Restore dropped columns (structure only)
            $table->string('cs2_db_host')->nullable();
            $table->unsignedInteger('cs2_db_port')->nullable();
            $table->string('cs2_db_database')->nullable();
            $table->string('cs2_db_username')->nullable();
            $table->string('cs2_db_password')->nullable();
            $table->string('cs2_tbl_players')->nullable();
            $table->string('cs2_tbl_bans')->nullable();
            $table->string('cs2_tbl_admins')->nullable();
            $table->unsignedInteger('sourcebans_sid')->nullable();

            // Drop new SourceBans per-server fields
            $table->dropColumn(['sb_db_host', 'sb_db_port', 'sb_db_database', 'sb_db_username', 'sb_db_password', 'sb_db_prefix', 'sb_sid']);
        });
    }
};
