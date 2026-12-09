<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'profile_bg_color',
                'profile_bg_image',
                'accent_color',
                'layout_choice',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'profile_bg_color')) {
                $table->string('profile_bg_color')->nullable();
            }
            if (! Schema::hasColumn('users', 'profile_bg_image')) {
                $table->string('profile_bg_image')->nullable();
            }
            if (! Schema::hasColumn('users', 'accent_color')) {
                $table->string('accent_color')->nullable();
            }
            if (! Schema::hasColumn('users', 'layout_choice')) {
                $table->string('layout_choice')->nullable();
            }
        });
    }
};
