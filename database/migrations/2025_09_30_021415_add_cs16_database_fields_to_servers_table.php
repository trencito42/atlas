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
        // Idempotent: the same columns are added by 2023_10_25_000001 and
        // 2025_09_30_021415; on a fresh install the servers table is created in between.
        if (! Schema::hasTable('servers') || ! Schema::hasColumn('servers', 'sb_sid') || Schema::hasColumn('servers', 'cs16_db_host')) {
            return;
        }

        Schema::table('servers', function (Blueprint $table) {
            // Add fields for CS 1.6 UltimateStats database connection
            $table->string('cs16_db_host')->nullable()->after('sb_sid');
            $table->integer('cs16_db_port')->nullable()->after('cs16_db_host');
            $table->string('cs16_db_database')->nullable()->after('cs16_db_port');
            $table->string('cs16_db_username')->nullable()->after('cs16_db_database');
            $table->string('cs16_db_password')->nullable()->after('cs16_db_username');
            $table->string('cs16_tbl_stats')->nullable()->default('ultimate_stats')->after('cs16_db_password');
            $table->string('cs16_tbl_weapons')->nullable()->default('ultimate_weapons')->after('cs16_tbl_stats');
            $table->string('cs16_tbl_maps')->nullable()->default('ultimate_maps')->after('cs16_tbl_weapons');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            // Remove fields
            $table->dropColumn([
                'cs16_db_host',
                'cs16_db_port',
                'cs16_db_database',
                'cs16_db_username',
                'cs16_db_password',
                'cs16_tbl_stats',
                'cs16_tbl_weapons',
                'cs16_tbl_maps',
            ]);
        });
    }
};
