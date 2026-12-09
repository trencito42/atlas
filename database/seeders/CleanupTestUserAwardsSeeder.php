<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CleanupTestUserAwardsSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->warn('Cleaning up test-granted badges and achievements...');

        // 1) Remove badge assignments created by the test seeder (identified by pivot note)
        $deletedBadges = DB::table('user_badge')
            ->where('note', 'Test badge assignment')
            ->delete();

        $this->command?->info("Removed {$deletedBadges} test badge assignments (note='Test badge assignment').");

        // 2) Remove likely test-granted achievements from recent run
        // Heuristic: awarded_by = 1, progress_data is null, awarded_at within last 3 days
        $cutoff = Carbon::now()->subDays(3);
        $deletedAch = DB::table('user_achievements')
            ->where('awarded_by', 1)
            ->whereNull('progress_data')
            ->where('awarded_at', '>=', $cutoff)
            ->delete();

        $this->command?->info("Removed {$deletedAch} likely test achievement assignments (awarded_by=1, recent).");

        // 3) Clear users' favorite selections if they reference now-missing items
        // Set favorite_*_id to null when the referenced record no longer exists
        $updatedFavAch = DB::update(
            'UPDATE users u LEFT JOIN achievements a ON u.favorite_achievement_id = a.id
             SET u.favorite_achievement_id = NULL
             WHERE u.favorite_achievement_id IS NOT NULL AND a.id IS NULL'
        );

        $updatedFavBadge = DB::update(
            'UPDATE users u LEFT JOIN badges b ON u.favorite_badge_id = b.id
             SET u.favorite_badge_id = NULL
             WHERE u.favorite_badge_id IS NOT NULL AND b.id IS NULL'
        );

        $this->command?->info("Cleared favorite_achievement_id for {$updatedFavAch} users and favorite_badge_id for {$updatedFavBadge} users when invalid.");

        $this->command?->info('Cleanup complete.');
    }
}

