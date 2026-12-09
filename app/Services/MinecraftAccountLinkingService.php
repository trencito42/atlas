<?php

namespace App\Services;

use App\Models\User;
use App\Models\Achievement;
use App\Services\Plan\PlanDatabaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MinecraftAccountLinkingService
{
    private $planDb;

    public function __construct()
    {
        $this->planDb = new PlanDatabaseService();
    }

    /**
     * Link a Minecraft account to a website user
     */
    public function linkAccount(User $user, string $minecraftUuid): array
    {
        try {
            // Validate UUID format
            if (!$this->isValidUuid($minecraftUuid)) {
                return ['success' => false, 'error' => 'Invalid UUID format'];
            }

            // Check if user already has a linked account
            if ($user->minecraft_uuid) {
                return ['success' => false, 'error' => 'Account already has a linked Minecraft account'];
            }

            // Check if UUID exists in Plan database
            $planPlayer = $this->getPlanPlayer($minecraftUuid);
            if (!$planPlayer) {
                return ['success' => false, 'error' => 'Minecraft player not found in server database'];
            }

            // Check if UUID is already linked to another account
            $existingUser = User::where('minecraft_uuid', $minecraftUuid)->first();
            if ($existingUser && $existingUser->id !== $user->id) {
                return ['success' => false, 'error' => 'This Minecraft account is already linked to another forum user'];
            }

            // Update user with Minecraft information
            $user->update([
                'minecraft_uuid' => $minecraftUuid,
                'minecraft_username' => $planPlayer['name'],
                'minecraft_linked_at' => now(),
            ]);

            // Award achievement
            $this->awardMinecraftConnectedAchievement($user);

            Log::info('Minecraft account linked successfully', [
                'user_id' => $user->id,
                'minecraft_uuid' => $minecraftUuid,
                'minecraft_username' => $planPlayer['name']
            ]);

            return ['success' => true, 'message' => 'Minecraft account linked successfully'];
        } catch (\Exception $e) {
            Log::error('Failed to link Minecraft account', [
                'user_id' => $user->id,
                'minecraft_uuid' => $minecraftUuid,
                'error' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => 'Failed to link account: ' . $e->getMessage()];
        }
    }

    /**
     * Automatically link accounts based on matching usernames
     */
    public function autoLinkByUsername(User $user): bool
    {
        try {
            if (!$this->planDb->isConnected() || !$this->planDb->hasData()) {
                return false;
            }

            // Search for Plan player with matching username
            $planPlayer = $this->planDb->getConnection()->table('plan_users')
                ->where('name', 'LIKE', $user->name)
                ->orWhere('name', 'LIKE', $user->steam_username)
                ->first();

            if ($planPlayer) {
                $result = $this->linkAccount($user, $planPlayer->uuid);
                return $result['success'];
            }

            return false;
        } catch (\Exception $e) {
            Log::error('Auto-link failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Unlink Minecraft account from user
     */
    public function unlinkAccount(User $user): bool
    {
        try {
            $user->update([
                'minecraft_uuid' => null,
                'minecraft_username' => null,
                'minecraft_linked_at' => null,
            ]);

            Log::info('Minecraft account unlinked', ['user_id' => $user->id]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to unlink Minecraft account', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get user's Minecraft statistics from Plan database
     */
    public function getUserMinecraftStats(User $user): array
    {
        if (!$user->minecraft_uuid || !$this->planDb->isConnected()) {
            return [];
        }

        try {
            // Get user stats from Plan database
            $planUser = $this->planDb->getConnection()->table('plan_users')
                ->where('uuid', $user->minecraft_uuid)
                ->first();

            if (!$planUser) {
                return [];
            }

            // Get session stats
            $sessions = $this->planDb->getConnection()->table('plan_sessions')
                ->where('user_id', $planUser->id)
                ->get();

            $totalPlaytime = $sessions->sum(function($session) {
                return $session->session_end > 0 ? ($session->session_end - $session->session_start) : 0;
            });

            $lastSession = $sessions->sortByDesc('session_start')->first();

            return [
                'total_playtime' => $this->formatPlaytime($totalPlaytime / 1000),
                'session_count' => $sessions->count(),
                'first_join' => $planUser->registered ? Carbon::createFromTimestamp($planUser->registered / 1000)->format('M j, Y') : 'Unknown',
                'last_seen' => $lastSession ? Carbon::createFromTimestamp($lastSession->session_start / 1000)->diffForHumans() : 'Never',
                'is_online' => $sessions->where('session_end', 0)->count() > 0,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get user Minecraft stats', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Check if user can link account (not already linked, etc.)
     */
    public function canLinkAccount(User $user): array
    {
        $result = [
            'can_link' => true,
            'reasons' => []
        ];

        if ($user->minecraft_uuid) {
            $result['can_link'] = false;
            $result['reasons'][] = 'Account already linked';
        }

        if (!$this->planDb->isConnected()) {
            $result['can_link'] = false;
            $result['reasons'][] = 'Plan database not available';
        }

        if (!$this->planDb->hasData()) {
            $result['can_link'] = false;
            $result['reasons'][] = 'No player data available';
        }

        return $result;
    }

    private function getPlanPlayer(string $uuid): ?array
    {
        if (!$this->planDb->isConnected()) {
            return null;
        }

        try {
            $player = $this->planDb->getConnection()->table('plan_users')
                ->where('uuid', $uuid)
                ->first();

            return $player ? [
                'name' => $player->name,
                'uuid' => $player->uuid,
                'registered' => $player->registered
            ] : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function awardMinecraftConnectedAchievement(User $user): void
    {
        try {
            $achievement = Achievement::where('name', 'Minecraft Connected')->first();
            
            if (!$achievement) {
                // Create the achievement if it doesn't exist
                $achievement = Achievement::create([
                    'name' => 'Minecraft Connected',
                    'description' => 'Connected your Minecraft account to your profile',
                    'icon' => 'sports_esports',
                    'criteria' => json_encode([
                        'type' => 'minecraft_linked',
                        'required' => true
                    ]),
                    'points' => 10,
                    'type' => 'automatic',
                    'is_active' => true,
                ]);
            }
            
            // Check if user already has this achievement
            if (!$user->achievements()->where('achievement_id', $achievement->id)->exists()) {
                // Award the achievement
                $user->achievements()->attach($achievement->id, [
                    'awarded_at' => now(),
                ]);
                
                Log::info('Minecraft Connected achievement awarded', [
                    'user_id' => $user->id,
                    'achievement_id' => $achievement->id
                ]);
                
                // Optionally notify the user
                try {
                    $user->notify(new \App\Notifications\AchievementEarned($achievement));
                } catch (\Throwable $e) {
                    // Ignore notification failures
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to award Minecraft Connected achievement', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function isValidUuid(string $uuid): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid);
    }

    private function formatPlaytime(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        
        $minutes = floor($seconds / 60);
        $seconds = $seconds % 60;
        
        if ($minutes < 60) {
            return $minutes . 'm ' . $seconds . 's';
        }
        
        $hours = floor($minutes / 60);
        $minutes = $minutes % 60;
        
        if ($hours < 24) {
            return $hours . 'h ' . $minutes . 'm';
        }
        
        $days = floor($hours / 24);
        $hours = $hours % 24;
        
        return $days . 'd ' . $hours . 'h ' . $minutes . 'm';
    }
}