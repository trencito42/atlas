<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core clean-up of the legacy CS2 plugin columns on `servers`. This used to
 * happen inside the SourceBans migration 2025_09_21_132000, which now
 * belongs to the gaming.sourcebans module. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $legacy = ['cs2_db_host', 'cs2_db_port', 'cs2_db_database', 'cs2_db_username', 'cs2_db_password',
            'cs2_tbl_players', 'cs2_tbl_bans', 'cs2_tbl_admins', 'sourcebans_sid'];

        $existing = array_values(array_filter($legacy, fn ($c) => Schema::hasColumn('servers', $c)));
        if ($existing !== []) {
            Schema::table('servers', fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }

    public function down(): void
    {
        // Legacy columns are not restored.
    }
};
