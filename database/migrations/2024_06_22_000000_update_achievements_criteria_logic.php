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
        // No-op on fresh installs (table created later); the reconcile
        // migration performs the same idempotent conversion afterwards.
        if (! Schema::hasTable('achievements')) {
            return;
        }

        // Update existing achievements to use the new multi-criteria format
        // This preserves backward compatibility
        $achievements = \App\Models\Achievement::where('type', 'automatic')->get();
        
        foreach ($achievements as $achievement) {
            if (!is_array($achievement->criteria) || empty($achievement->criteria)) {
                continue;
            }
            
            // Skip if already in the new format
            if (isset($achievement->criteria['items'])) {
                continue;
            }
            
            // Convert old format to new format
            $newCriteria = [
                'logic' => 'AND',
                'items' => [$achievement->criteria]
            ];
            
            $achievement->criteria = $newCriteria;
            $achievement->save();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert achievements to use the single-criteria format
        $achievements = \App\Models\Achievement::where('type', 'automatic')->get();
        
        foreach ($achievements as $achievement) {
            if (!is_array($achievement->criteria) || empty($achievement->criteria)) {
                continue;
            }
            
            // Skip if not in the new format
            if (!isset($achievement->criteria['items']) || !is_array($achievement->criteria['items']) || empty($achievement->criteria['items'])) {
                continue;
            }
            
            // Take the first criteria and use it as the single criteria
            $achievement->criteria = $achievement->criteria['items'][0];
            $achievement->save();
        }
    }
};