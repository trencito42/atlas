<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestUserAchievementsBadgesSeeder extends Seeder
{
    public function run(): void
    {
        // Get all users
        $users = User::all();

        if ($users->isEmpty()) {
            echo "No users found. Please create users first.\n";

            return;
        }

        // Get some achievements and badges
        $achievements = Achievement::where('is_active', true)->take(5)->get();
        $badges = Badge::where('is_active', true)->take(10)->get();

        if ($achievements->isEmpty()) {
            echo "No achievements found. Creating some test achievements...\n";
            $this->createTestAchievements();
            $achievements = Achievement::where('is_active', true)->take(5)->get();
        }

        if ($badges->isEmpty()) {
            echo "No badges found. Creating some test badges...\n";
            $this->createTestBadges();
            $badges = Badge::where('is_active', true)->take(10)->get();
        }

        // Assign achievements and badges to users
        foreach ($users as $user) {
            // Assign 2-3 random achievements
            $userAchievements = $achievements->random(min(3, $achievements->count()));
            foreach ($userAchievements as $achievement) {
                $user->achievements()->syncWithoutDetaching([
                    $achievement->id => [
                        'awarded_at' => now()->subDays(rand(1, 30)),
                        'awarded_by' => 1, // Admin user
                        'progress_data' => null,
                    ],
                ]);
            }

            // Assign 3-5 random badges
            $userBadges = $badges->random(min(5, $badges->count()));
            foreach ($userBadges as $badge) {
                $user->badges()->syncWithoutDetaching([
                    $badge->id => [
                        'awarded_at' => now()->subDays(rand(1, 60)),
                        'awarded_by' => 1, // Admin user
                        'note' => 'Test badge assignment',
                    ],
                ]);
            }

            echo 'Assigned '.$userAchievements->count().' achievements and '.$userBadges->count()." badges to {$user->name}\n";
        }
    }

    private function createTestAchievements()
    {
        $achievements = [
            [
                'name' => 'First Post',
                'description' => 'Made your first post on the forum',
                'icon' => 'chat',
                'color' => '#10b981',
                'points' => 10,
                'type' => 'manual',
                'criteria' => ['posts_count' => 1],
                'is_active' => true,
            ],
            [
                'name' => 'Getting Active',
                'description' => 'Posted 10 times on the forum',
                'icon' => 'local_fire_department',
                'color' => '#f59e0b',
                'points' => 25,
                'type' => 'manual',
                'criteria' => ['posts_count' => 10],
                'is_active' => true,
            ],
            [
                'name' => 'Topic Starter',
                'description' => 'Created your first topic',
                'icon' => 'add_circle',
                'color' => '#3b82f6',
                'points' => 15,
                'type' => 'manual',
                'criteria' => ['topics_count' => 1],
                'is_active' => true,
            ],
            [
                'name' => 'Community Member',
                'description' => 'Been a member for 30 days',
                'icon' => 'group',
                'color' => '#8b5cf6',
                'points' => 20,
                'type' => 'manual',
                'criteria' => ['days_registered' => 30],
                'is_active' => true,
            ],
            [
                'name' => 'Popular',
                'description' => 'Received 50 post likes',
                'icon' => 'fas fa-heart',
                'color' => '#ef4444',
                'points' => 30,
                'type' => 'manual',
                'criteria' => ['likes_received' => 50],
                'is_active' => true,
            ],
        ];

        foreach ($achievements as $achievement) {
            Achievement::create($achievement);
        }
    }

    private function createTestBadges()
    {
        $badges = [
            [
                'name' => 'Early Adopter',
                'slug' => 'early-adopter',
                'description' => 'One of the first members',
                'image_path' => '/storage/badges/early-adopter.png',
                'is_active' => true,
            ],
            [
                'name' => 'VIP Member',
                'slug' => 'vip-member',
                'description' => 'VIP supporter',
                'image_path' => '/storage/badges/vip.png',
                'is_active' => true,
            ],
            [
                'name' => 'Forum Veteran',
                'slug' => 'forum-veteran',
                'description' => 'Long-time forum member',
                'image_path' => '/storage/badges/veteran.png',
                'is_active' => true,
            ],
            [
                'name' => 'Helper',
                'slug' => 'helper',
                'description' => 'Helps other community members',
                'image_path' => '/storage/badges/helper.png',
                'is_active' => true,
            ],
            [
                'name' => 'Steam Connected',
                'slug' => 'steam-connected',
                'description' => 'Connected Steam account',
                'image_path' => '/storage/badges/steam.png',
                'is_active' => true,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::create($badge);
        }
    }
}
