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
        // On a fresh install this migration sorts before the achievements tables
        // exist. It then does nothing; 2025_09_18_232900_reconcile_achievement_criteria
        // applies the same changes once the tables are created.
        if (! Schema::hasTable('achievements') || ! Schema::hasTable('user_achievements')) {
            return;
        }

        // First, we'll modify the achievements table to include new fields
        Schema::table('achievements', function (Blueprint $table) {
            // Add a new field for achievement condition logic (all/any) if it doesn't exist
            if (!Schema::hasColumn('achievements', 'criteria_logic')) {
                $table->string('criteria_logic')->default('all')->after('criteria');
            }
            
            // Ensure the criteria field is JSON
            $table->json('criteria')->nullable()->change();
        });
        
        // Create a new table for achievement criteria for more complex achievements (if it doesn't exist)
        if (!Schema::hasTable('achievement_criteria')) {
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
        
        // Update user_achievements table to support progress tracking for each criterion
        Schema::table('user_achievements', function (Blueprint $table) {
            if (!Schema::hasColumn('user_achievements', 'progress_data')) {
                $table->json('progress_data')->nullable()->after('awarded_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally non-destructive: progress_data and criteria_logic are
        // part of the current schema (see the reconcile migration).
    }
};