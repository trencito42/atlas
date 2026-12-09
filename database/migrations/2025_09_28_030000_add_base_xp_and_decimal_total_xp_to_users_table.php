<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add base_xp first
            if (! Schema::hasColumn('users', 'base_xp')) {
                $table->decimal('base_xp', 12, 2)->nullable()->after('total_xp');
            }
        });
        // Change total_xp to decimal
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('total_xp', 12, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revert total_xp to integer (may lose fractional part)
            $table->integer('total_xp')->default(0)->change();
            if (Schema::hasColumn('users', 'base_xp')) {
                $table->dropColumn('base_xp');
            }
        });
    }
};
