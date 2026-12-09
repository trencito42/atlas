<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->boolean('is_supporter')->default(false)->after('legend_order');
            $table->decimal('xp_multiplier', 5, 2)->default(1.00)->after('is_supporter');
            $table->integer('max_status_length')->nullable()->after('xp_multiplier');
            $table->string('avatar_frame_style')->nullable()->after('max_status_length');
            $table->json('perks')->nullable()->after('avatar_frame_style');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['is_supporter', 'xp_multiplier', 'max_status_length', 'avatar_frame_style', 'perks']);
        });
    }
};
