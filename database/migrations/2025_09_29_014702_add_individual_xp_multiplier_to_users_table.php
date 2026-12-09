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
            $table->decimal('individual_xp_multiplier', 5, 2)->nullable()->after('total_xp');
            $table->timestamp('individual_xp_multiplier_expires_at')->nullable()->after('individual_xp_multiplier');
            $table->text('individual_xp_multiplier_reason')->nullable()->after('individual_xp_multiplier_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['individual_xp_multiplier', 'individual_xp_multiplier_expires_at', 'individual_xp_multiplier_reason']);
        });
    }
};
