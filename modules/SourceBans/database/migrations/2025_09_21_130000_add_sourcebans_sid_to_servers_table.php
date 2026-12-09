<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Legacy column, removed again by 2025_09_21_132000. Skip when the legacy
        // CS2 columns are already gone (core drops them on fresh installs).
        if (! Schema::hasColumn('servers', 'cs2_tbl_admins') || Schema::hasColumn('servers', 'sourcebans_sid')) {
            return;
        }

        Schema::table('servers', function (Blueprint $table) {
            $table->unsignedInteger('sourcebans_sid')->nullable()->after('cs2_tbl_admins');
        });
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table) {
            $table->dropColumn('sourcebans_sid');
        });
    }
};

