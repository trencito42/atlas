<?php

namespace App\Console\Commands;

use App\Models\Achievement;
use Illuminate\Console\Command;

class SeedDefaultAchievements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'achievements:seed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed default achievements for the platform';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $achievements = [
            // Manual achievements
            [
                'name' => 'Welcome!',
                'description' => 'Welcome to the community! Thanks for joining our gaming community.',
                'icon' => 'fas fa-hand-wave',
                'color' => '#10B981',
                'points' => 5,
                'type' => 'manual',
                'criteria' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Steam Connected',
                'description' => 'Connected your Steam account to your the community profile.',
                'icon' => 'fab fa-steam',
                'color' => '#1E90FF',
                'points' => 10,
                'type' => 'manual',
                'criteria' => null,
                'is_active' => true,
            ],
            
            // Automatic achievements - Posts
            [
                'name' => 'First Post',
                'description' => 'Made your very first post on the forums.',
                'icon' => 'fas fa-comment',
                'color' => '#F59E0B',
                'points' => 10,
                'type' => 'automatic',
                'criteria' => ['type' => 'posts_count', 'count' => 1],
                'is_active' => true,
            ],
            [
                'name' => 'Getting Active',
                'description' => 'Posted 10 messages on the forums.',
                'icon' => 'fas fa-comments',
                'color' => '#F59E0B',
                'points' => 25,
                'type' => 'automatic',
                'criteria' => ['type' => 'posts_count', 'count' => 10],
                'is_active' => true,
            ],
            [
                'name' => 'Chatty Member',
                'description' => 'Posted 50 messages on the forums.',
                'icon' => 'fas fa-comment-dots',
                'color' => '#F59E0B',
                'points' => 50,
                'type' => 'automatic',
                'criteria' => ['type' => 'posts_count', 'count' => 50],
                'is_active' => true,
            ],
            [
                'name' => 'Forum Regular',
                'description' => 'Posted 100 messages on the forums.',
                'icon' => 'fas fa-fire',
                'color' => '#EF4444',
                'points' => 100,
                'type' => 'automatic',
                'criteria' => ['type' => 'posts_count', 'count' => 100],
                'is_active' => true,
            ],
            
            // Automatic achievements - Topics
            [
                'name' => 'Topic Starter',
                'description' => 'Created your first topic on the forums.',
                'icon' => 'fas fa-plus-circle',
                'color' => '#8B5CF6',
                'points' => 15,
                'type' => 'automatic',
                'criteria' => ['type' => 'topics_count', 'count' => 1],
                'is_active' => true,
            ],
            [
                'name' => 'Discussion Leader',
                'description' => 'Created 5 topics on the forums.',
                'icon' => 'fas fa-crown',
                'color' => '#8B5CF6',
                'points' => 40,
                'type' => 'automatic',
                'criteria' => ['type' => 'topics_count', 'count' => 5],
                'is_active' => true,
            ],
            
            // Automatic achievements - Membership
            [
                'name' => 'One Week In',
                'description' => 'Been a member of the community for 7 days.',
                'icon' => 'fas fa-calendar-week',
                'color' => '#06B6D4',
                'points' => 15,
                'type' => 'automatic',
                'criteria' => ['type' => 'member_days', 'days' => 7],
                'is_active' => true,
            ],
            [
                'name' => 'Monthly Member',
                'description' => 'Been a member of the community for 30 days.',
                'icon' => 'fas fa-calendar-alt',
                'color' => '#06B6D4',
                'points' => 30,
                'type' => 'automatic',
                'criteria' => ['type' => 'member_days', 'days' => 30],
                'is_active' => true,
            ],
            [
                'name' => 'Veteran Member',
                'description' => 'Been a member of the community for 6 months.',
                'icon' => 'fas fa-medal',
                'color' => '#DC2626',
                'points' => 100,
                'type' => 'automatic',
                'criteria' => ['type' => 'member_days', 'days' => 180],
                'is_active' => true,
            ],
            
            // Meta achievements
            [
                'name' => 'Achievement Hunter',
                'description' => 'Earned 5 different achievements.',
                'icon' => 'fas fa-trophy',
                'color' => '#FFD700',
                'points' => 50,
                'type' => 'automatic',
                'criteria' => ['type' => 'achievements_count', 'count' => 5],
                'is_active' => true,
            ],
        ];

        foreach ($achievements as $achievementData) {
            $existing = Achievement::where('name', $achievementData['name'])->first();
            
            if (!$existing) {
                Achievement::create($achievementData);
                $this->info("Created achievement: {$achievementData['name']}");
            } else {
                $this->info("Achievement already exists: {$achievementData['name']}");
            }
        }

        $this->info('Default achievements seeded successfully!');
        
        return 0;
    }
}
