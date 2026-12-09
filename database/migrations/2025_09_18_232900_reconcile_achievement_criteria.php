<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Applies the achievement-criteria changes from two older migrations
 * (2023_07_31_213000 and 2024_06_22_000000) that sort before the achievement
 * tables are created. Fully idempotent, so databases that already ran them
 * are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('achievements') && ! Schema::hasColumn('achievements', 'criteria_logic')) {
            Schema::table('achievements', function (Blueprint $table) {
                $table->string('criteria_logic')->default('all')->after('criteria');
            });
        }

        if (! Schema::hasTable('achievement_criteria') && Schema::hasTable('achievements')) {
            Schema::create('achievement_criteria', function (Blueprint $table) {
                $table->id();
                $table->foreignId('achievement_id')->constrained()->onDelete('cascade');
                $table->string('type');
                $table->string('operation')->default('equals');
                $table->string('value');
                $table->string('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('required_count')->default(1);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('user_achievements') && ! Schema::hasColumn('user_achievements', 'progress_data')) {
            Schema::table('user_achievements', function (Blueprint $table) {
                $table->json('progress_data')->nullable();
            });
        }

        // Convert single-criterion JSON to the {logic, items[]} format.
        if (Schema::hasTable('achievements')) {
            DB::table('achievements')->where('type', 'automatic')->whereNotNull('criteria')
                ->orderBy('id')->each(function ($row) {
                    $criteria = json_decode($row->criteria, true);
                    if (! is_array($criteria) || $criteria === [] || isset($criteria['items'])) {
                        return;
                    }
                    DB::table('achievements')->where('id', $row->id)->update([
                        'criteria' => json_encode(['logic' => 'AND', 'items' => [$criteria]]),
                    ]);
                });
        }
    }

    public function down(): void
    {
        // Non-destructive by design.
    }
};
