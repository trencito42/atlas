<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'details') && !Schema::hasColumn('audit_logs', 'new_values')) {
                $table->renameColumn('details', 'new_values');
            }
        });
        
        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'old_values')) {
                $table->json('old_values')->nullable()->after('new_values');
            }
        });
    }

    public function down()
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->renameColumn('event', 'action');
            $table->renameColumn('auditable_type', 'target_type');
            $table->renameColumn('auditable_id', 'target_id');
            $table->renameColumn('user_id', 'actor_id');
            $table->renameColumn('new_values', 'details');
            $table->dropColumn('old_values');
        });
    }
};