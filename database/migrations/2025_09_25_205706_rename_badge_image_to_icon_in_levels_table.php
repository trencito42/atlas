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
        // Newer schemas create levels.icon directly; only rename legacy columns.
        if (! Schema::hasColumn('levels', 'badge_image') || Schema::hasColumn('levels', 'icon')) {
            return;
        }

        Schema::table('levels', function (Blueprint $table) {
            $table->renameColumn('badge_image', 'icon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('levels', 'icon') || Schema::hasColumn('levels', 'badge_image')) {
            return;
        }

        Schema::table('levels', function (Blueprint $table) {
            $table->renameColumn('icon', 'badge_image');
        });
    }
};
