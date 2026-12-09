<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('avatar');
            $table->string('profile_bg_color')->nullable()->after('bio');
            $table->string('profile_bg_image')->nullable()->after('profile_bg_color');
            $table->string('accent_color')->nullable()->after('profile_bg_image');
            $table->string('theme_preference')->nullable()->default(null)->after('accent_color');
            $table->string('layout_choice')->nullable()->after('theme_preference');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'cover_image',
                'profile_bg_color',
                'profile_bg_image',
                'accent_color',
                'theme_preference',
                'layout_choice',
            ]);
        });
    }
};

