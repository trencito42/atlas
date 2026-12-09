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
        Schema::table('levels', function (Blueprint $table) {
            $table->renameColumn('min_posts', 'min_xp');
            $table->renameColumn('max_posts', 'max_xp');
            // Icon column already exists from create migration
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('levels', function (Blueprint $table) {
            $table->renameColumn('min_xp', 'min_posts');
            $table->renameColumn('max_xp', 'max_posts');
            // Icon column remains
        });
    }
};
