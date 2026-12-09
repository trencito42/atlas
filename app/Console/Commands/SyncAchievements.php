<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Achievement;
use App\Events\UserActivityEvent;
use Carbon\Carbon;

class SyncAchievements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'achievements:sync {--user=* : Specific user IDs to sync} {--achievement=* : Specific achievement IDs to sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync achievements to existing users based on their current data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting achievement synchronization...');
        
        // Get users to sync
        $userIds = $this->option('user');
        $users = $userIds ? User::whereIn('id', $userIds)->get() : User::all();
        
        // Get achievements to sync
        $achievementIds = $this->option('achievement');
        $achievements = $achievementIds ? Achievement::whereIn('id', $achievementIds)->get() : Achievement::all();
        
        $this->info("Processing {$users->count()} users and {$achievements->count()} achievements...");
        
        $syncedCount = 0;
        $progressBar = $this->output->createProgressBar($users->count());
        
        foreach ($users as $user) {
            $userSyncCount = 0;
            
            foreach ($achievements as $achievement) {
                // Skip if user already has this achievement
                if ($user->achievements->contains($achievement->id)) {
                    continue;
                }
                
                $shouldAward = $this->shouldAwardAchievement($user, $achievement);
                
                if ($shouldAward) {
                    // Award the achievement
                    $user->achievements()->attach($achievement->id, [
                        'awarded_at' => Carbon::now(),
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    
                    $userSyncCount++;
                    $syncedCount++;
                }
            }
            
            if ($userSyncCount > 0) {
                $this->line("");
                $this->info("✓ Awarded {$userSyncCount} achievements to {$user->name}");
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->line("");
        $this->info("Synchronization completed! Awarded {$syncedCount} achievements total.");
        
        return 0;
    }
    
    /**
     * Determine if a user should be awarded a specific achievement
     */
    private function shouldAwardAchievement(User $user, Achievement $achievement): bool
    {
        // Handle different achievement types based on their criteria
        switch ($achievement->name) {
            case 'Welcome!':
            case 'Welcome to LASTCS':
                // All registered users should have this
                return true;
                
            case 'Achievement Hunter':
                // Users with 5+ achievements
                return $user->achievements->count() >= 4; // Will be 5 after adding this one
                
            case 'First Post':
                // Users with at least 1 post
                return $user->posts()->count() > 0;
                
            case 'Active Member':
                // Users with 10+ posts
                return $user->posts()->count() >= 10;
                
            case 'Topic Starter':
                // Users with at least 1 topic
                return $user->topics()->count() > 0;
                
            case 'Forum Regular':
                // Users with 50+ posts
                return $user->posts()->count() >= 50;
                
            case 'Steam Connected':
                // Users with Steam account linked
                return !empty($user->steam_id);
                
            case 'Long-time Member':
                // Users registered for 30+ days
                return $user->created_at->diffInDays(Carbon::now()) >= 30;
                
            default:
                // For custom achievements, check if they have criteria defined
                if ($achievement->criteria) {
                    $criteria = is_array($achievement->criteria) 
                        ? $achievement->criteria 
                        : json_decode($achievement->criteria, true);
                    return $this->evaluateCriteria($user, $criteria);
                }
                
                return false;
        }
    }
    
    /**
     * Evaluate achievement criteria
     */
    private function evaluateCriteria(User $user, ?array $criteria): bool
    {
        if (!$criteria || !isset($criteria['type'])) {
            return false;
        }
        
        // Handle single criteria object (not array of criteria)
        switch ($criteria['type']) {
            case 'posts_count':
                return $user->posts()->count() >= ($criteria['count'] ?? 0);
                
            case 'topics_count':
                return $user->topics()->count() >= ($criteria['count'] ?? 0);
                
            case 'days_registered':
                return $user->created_at->diffInDays(Carbon::now()) >= ($criteria['count'] ?? 0);
                
            case 'has_steam':
                return !empty($user->steam_id);
                
            default:
                return false;
        }
    }
}
