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
        Schema::table('unban_appeals', function (Blueprint $table) {
            $table->string('appeal_type')->default('site')->after('message');
            $table->unsignedBigInteger('server_id')->nullable()->after('appeal_type');
            
            $table->foreign('server_id')
                  ->references('id')
                  ->on('servers')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unban_appeals', function (Blueprint $table) {
            $table->dropForeign(['server_id']);
            $table->dropColumn(['appeal_type', 'server_id']);
        });
    }
};