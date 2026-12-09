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
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('image_url')->nullable();
            $table->string('badge_id')->nullable();
            $table->boolean('all_servers_access')->default(false);
            $table->json('server_ids')->nullable();
            $table->string('theme')->nullable();
            $table->json('perks')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'image_url',
                'badge_id',
                'all_servers_access',
                'server_ids',
                'theme',
                'perks',
            ]);
        });
    }
};
