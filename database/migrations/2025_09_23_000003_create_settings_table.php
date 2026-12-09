<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // An earlier migration (2025_09_18_170350) creates a narrower settings
        // table; add the missing columns instead of skipping.
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (! Schema::hasColumn('settings', 'group')) {
                    $table->string('group')->nullable()->index();
                }
                if (! Schema::hasColumn('settings', 'type')) {
                    $table->string('type')->default('string');
                }
            });
        }

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('group')->nullable();
                $table->string('type')->default('string');
                $table->timestamps();
                
                $table->index(['key']);
                $table->index(['group']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('settings');
    }
};