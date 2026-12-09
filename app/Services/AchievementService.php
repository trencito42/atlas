<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AchievementService
{
    /**
     * Check and award automatic achievements for a user
     */
    public function checkAutoAchievements(User $user): array
    {
        $awarded = [];
        
        $automaticAchievements = Achievement::where('type', 'automatic')
                                          ->where('is_active', true)
                                          ->whereNotNull('criteria')
                                          ->get();

        foreach ($automaticAchievements as $achievement) {
            if ($this->userMeetsCriteria($user, $achievement) && !$user->hasAchievement($achievement)) {
                $user->awardAchievement($achievement);
                $awarded[] = $achievement;
                
                Log::info('Auto-awarded achievement', [
                    'user_id' => $user->id,
                    'achievement_id' => $achievement->id,
                    'achievement_name' => $achievement->name
                ]);
            }
        }

        return $awarded;
    }

    /**
     * Check if user meets achievement criteria
     * Supports:
     * - Legacy single criteria: { type: 'posts_count', count: 10 }
     * - Standard multi-criteria: { logic: 'AND'|'OR', items: [ {type: 'posts_count', count: 10}, ... ] }
     * - Advanced criteria from AchievementCriterion model (via relation)
     */
    private function userMeetsCriteria(User $user, Achievement $achievement): bool
    {
        // First check for advanced criteria in the related table
        $advancedCriteria = $achievement->advancedCriteria()->where('is_active', true)->get();
        
        if ($advancedCriteria->count() > 0) {
            $logic = $achievement->criteria_logic ?? 'all';
            
            if ($logic === 'all' || $logic === 'AND') {
                // All criteria must be met
                foreach ($advancedCriteria as $criterion) {
                    if (!$this->checkSingleCriterion($user, $criterion->type, $criterion->operation, $criterion->value, $criterion->required_count)) {
                        return false;
                    }
                }
                return true;
            } else {
                // Any criteria can be met
                foreach ($advancedCriteria as $criterion) {
                    if ($this->checkSingleCriterion($user, $criterion->type, $criterion->operation, $criterion->value, $criterion->required_count)) {
                        return true;
                    }
                }
                return false;
            }
        }
        
        // Fall back to criteria in JSON field
        $criteria = $achievement->criteria;

        if (!is_array($criteria) || empty($criteria)) {
            return false;
        }

        // Advanced multi-criteria
        if (isset($criteria['items']) && is_array($criteria['items'])) {
            $logic = strtoupper($criteria['logic'] ?? 'AND');
            $results = [];
            $criteriaCount = 0;
            
            foreach ($criteria['items'] as $item) {
                if (!is_array($item)) { 
                    continue; 
                }
                $criteriaCount++;
                $type = $item['type'] ?? null;
                $results[] = match ($type) {
                    'posts_count' => $this->checkPostsCount($user, $item),
                    'topics_count' => $this->checkTopicsCount($user, $item),
                    'member_days' => $this->checkMemberDays($user, $item),
                    'achievements_count' => $this->checkAchievementsCount($user, $item),
                    'login_streak' => $this->checkLoginStreak($user, $item),
                    'likes_received' => $this->checkLikesReceived($user, $item),
                    'likes_given' => $this->checkLikesGiven($user, $item),
                    'best_answers' => $this->checkBestAnswers($user, $item),
                    'steam_linked' => $this->checkSteamLinked($user, $item),
                    'status_updates' => $this->checkStatusUpdates($user, $item),
                    'followers_count' => $this->checkFollowersCount($user, $item),
                    'following_count' => $this->checkFollowingCount($user, $item),
                    default => false,
                };
            }
            
            // No valid criteria found
            if ($criteriaCount === 0) {
                return false;
            }
            
            return $logic === 'OR' 
                ? in_array(true, $results, true) // ANY criteria must match
                : !in_array(false, $results, true); // ALL criteria must match
        }

        // Legacy single-criteria
        $type = $criteria['type'] ?? null;
        return match ($type) {
            'posts_count' => $this->checkPostsCount($user, $criteria),
            'topics_count' => $this->checkTopicsCount($user, $criteria),
            'member_days' => $this->checkMemberDays($user, $criteria),
            'achievements_count' => $this->checkAchievementsCount($user, $criteria),
            'login_streak' => $this->checkLoginStreak($user, $criteria),
            'likes_received' => $this->checkLikesReceived($user, $criteria),
            'likes_given' => $this->checkLikesGiven($user, $criteria),
            'best_answers' => $this->checkBestAnswers($user, $criteria),
            'status_updates' => $this->checkStatusUpdates($user, $criteria),
            'followers_count' => $this->checkFollowersCount($user, $criteria),
            'following_count' => $this->checkFollowingCount($user, $criteria),
            default => false,
        };
    }

    /**
     * Check if a user meets a single criterion with advanced operation support
     */
    private function checkSingleCriterion(User $user, string $type, string $operation, $value, int $requiredCount = 1): bool
    {
        if ($type === 'group_member') {
            return $user->groups()->where('groups.id', (int) $value)->exists();
        }

        // Get the actual value from the user based on criterion type
        $actualValue = $this->getUserValueForCriterion($user, $type);
        
        // For boolean types, simplify the comparison
        if (is_bool($actualValue)) {
            return $actualValue === ($value === 'true' || $value === '1' || $value === true);
        }
        
        // Compare using the specified operation
        return match ($operation) {
            'equals' => $actualValue == $value,
            'greater_than' => $actualValue > $value,
            'less_than' => $actualValue < $value,
            'greater_than_or_equal' => $actualValue >= $value,
            'less_than_or_equal' => $actualValue <= $value,
            default => $actualValue >= $value, // Default to greater_than_or_equal
        };
    }
    
    /**
     * Get a user value for a specific criterion type
     */
    private function getUserValueForCriterion(User $user, string $type): mixed
    {
        return match ($type) {
            'post_count' => $user->posts()->count(),
            'topic_count' => $user->topics()->count(),
            'reply_count' => $user->posts()->where('is_topic_start', false)->count(),
            'registration_days' => $user->created_at->diffInDays(now()),
            'xp_points' => $user->xp,
            'consecutive_days' => $user->streak_days ?? 0,
            'likes_received' => $user->posts()->withCount('likes')->get()->sum('likes_count'),
            'likes_given' => $user->likes()->count(),
            'best_answers' => $user->posts()->where('is_best_answer', true)->count(),
            'server_added' => 0, // servers have no owner column; criterion not supported yet
            'profile_complete' => $this->isProfileComplete($user),
            'forum_visit_count' => $user->visit_count ?? 0,
            'chat_message_count' => $user->chatMessages()->count(),
            'achievement_count' => $user->achievements()->count(),
            'followers_count' => $user->followers()->count(),
            'following_count' => $user->following()->count(),
            'status_updates' => $user->statusUpdates()->count(),
            default => 0,
        };
    }
    
    /**
     * Check if a user's profile is considered complete
     */
    private function isProfileComplete(User $user): bool
    {
        return !empty($user->avatar) && 
               !empty($user->cover_image) && 
               !empty($user->description) && 
               !empty($user->profile_links);
    }
    
    private function checkPostsCount(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->posts()->count();
        
        return $userCount >= $required;
    }
    
    private function checkLikesReceived(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->posts()->withCount('likes')->get()->sum('likes_count');
        
        return $userCount >= $required;
    }
    
    private function checkLikesGiven(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->likesGiven()->count();
        
        return $userCount >= $required;
    }
    
    private function checkBestAnswers(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->posts()->where('is_best_answer', true)->count();
        
        return $userCount >= $required;
    }
    
    private function checkStatusUpdates(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->statusUpdates()->count();
        
        return $userCount >= $required;
    }
    
    private function checkFollowersCount(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->followers()->count();
        
        return $userCount >= $required;
    }
    
    private function checkFollowingCount(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->following()->count();
        
        return $userCount >= $required;
    }

    private function checkTopicsCount(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->topics()->count();
        
        return $userCount >= $required;
    }

    private function checkMemberDays(User $user, array $criteria): bool
    {
        $required = $criteria['days'] ?? 0;
        $memberDays = $user->created_at->diffInDays(now());
        
        return $memberDays >= $required;
    }

    private function checkAchievementsCount(User $user, array $criteria): bool
    {
        $required = $criteria['count'] ?? 0;
        $userCount = $user->achievements()->count();
        
        return $userCount >= $required;
    }

    private function checkLoginStreak(User $user, array $criteria): bool
    {
        // This would require login tracking - placeholder for now
        $required = $criteria['days'] ?? 0;
        // TODO: Implement login streak tracking
        return false;
    }
    
    /**
     * Check if user has Steam account linked
     */
    private function checkSteamLinked(User $user, array $criteria): bool
    {
        return !empty($user->steam_id);
    }

    /**
     * Get available achievement criteria types
     */
    public static function getAvailableCriteriaTypes(): array
    {
        return [
            'posts_count' => [
                'name' => 'Posts Count',
                'description' => 'User has made a certain number of posts',
                'fields' => ['count' => 'Number of posts required']
            ],
            'topics_count' => [
                'name' => 'Topics Count', 
                'description' => 'User has created a certain number of topics',
                'fields' => ['count' => 'Number of topics required']
            ],
            'member_days' => [
                'name' => 'Membership Duration',
                'description' => 'User has been a member for a certain number of days',
                'fields' => ['days' => 'Number of days required']
            ],
            'achievements_count' => [
                'name' => 'Achievement Count',
                'description' => 'User has earned a certain number of other achievements',
                'fields' => ['count' => 'Number of achievements required']
            ],
            'steam_linked' => [
                'name' => 'Steam Account Linked',
                'description' => 'User has linked their Steam account',
                'fields' => []
            ],
        ];
    }
}