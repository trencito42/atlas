<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'accent_color')) {
                $table->dropColumn('accent_color');
            }
            if (Schema::hasColumn('users', 'profile_bg_color')) {
                $table->dropColumn('profile_bg_color');
            }
            if (Schema::hasColumn('users', 'profile_bg_image')) {
                $table->dropColumn('profile_bg_image');
            }
            if (Schema::hasColumn('users', 'layout_choice')) {
                $table->dropColumn('layout_choice');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'accent_color')) {
                $table->string('accent_color')->nullable();
            }
            if (! Schema::hasColumn('users', 'profile_bg_color')) {
                $table->string('profile_bg_color')->nullable();
            }
            if (! Schema::hasColumn('users', 'profile_bg_image')) {
                $table->string('profile_bg_image')->nullable();
            }
            if (! Schema::hasColumn('users', 'layout_choice')) {
                $table->string('layout_choice')->nullable();
            }
        });
    }
};
