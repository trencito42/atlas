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
        Schema::table('groups', function (Blueprint $table) {
            // Add custom CSS styling fields
            $table->boolean('use_custom_css')->default(false)->after('color');
            $table->text('css_prefix')->nullable()->after('use_custom_css');
            $table->text('css_suffix')->nullable()->after('css_prefix');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['use_custom_css', 'css_prefix', 'css_suffix']);
        });
    }
};
