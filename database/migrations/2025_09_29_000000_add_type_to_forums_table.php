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
        Schema::table('forums', function (Blueprint $table) {
            $table->enum('type', ['category', 'forum', 'subforum'])->default('forum')->after('name');
        });

        // Set existing forums to appropriate types
        // MySQL rejects a self-referencing subquery in UPDATE (error 1093), so
        // the parents are resolved first and the types applied in three passes.
        $parentIds = DB::table('forums')->whereNotNull('parent_id')->distinct()->pluck('parent_id')->all();

        DB::table('forums')->update(['type' => 'subforum']);
        DB::table('forums')->whereNull('parent_id')->whereNull('server_id')->update(['type' => 'category']);
        if ($parentIds !== []) {
            DB::table('forums')->whereNotNull('parent_id')->whereIn('id', $parentIds)->update(['type' => 'forum']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('forums', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
