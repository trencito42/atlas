<?php

namespace App\Services\Plan;

use App\Models\Server;
use Illuminate\Support\Facades\Cache;

class MinecraftPlanService
{
    private $database;
    private $server;

    public function __construct(Server $server)
    {
        $this->server = $server;
        $this->database = new PlanDatabaseService();
    }

    public function isAvailable(): bool
    {
        return config('plan.enabled', true) && 
               $this->database->isConnected() && 
               $this->database->hasData();
    }

    /**
     * Get comprehensive server analytics for the server page
     */
    public function getServerAnalytics(): array
    {
        if (!$this->isAvailable()) {
            return $this->getPlaceholderData();
        }

        return [
            'overview' => $this->database->getServerStats(),
            'top_players' => $this->database->getTopPlayers(15),
            'activity_chart' => $this->database->getPlayerActivity(30),
            'recent_activity' => $this->database->getRecentActivity(10),
            'playtime_leaderboard' => $this->database->getPlaytimeLeaderboard(10),
            'server_performance' => $this->database->getServerPerformance(),
        ];
    }

    /**
     * Get data for the main dashboard cards
     */
    public function getDashboardCards(): array
    {
        if (!$this->isAvailable()) {
            return $this->getPlaceholderCards();
        }

        $stats = $this->database->getServerStats();
        
        return [
            [
                'title' => 'Total Players',
                'value' => number_format($stats['total_players']),
                'icon' => 'people',
                'color' => 'emerald'
            ],
            [
                'title' => 'Today\'s Players',
                'value' => number_format($stats['unique_players_today']),
                'icon' => 'today',
                'color' => 'blue'
            ],
            [
                'title' => 'Average Playtime',
                'value' => $stats['average_playtime'],
                'icon' => 'schedule',
                'color' => 'purple'
            ],
            [
                'title' => 'Peak Players',
                'value' => number_format($stats['peak_players']),
                'icon' => 'trending_up',
                'color' => 'amber'
            ],
        ];
    }

    /**
     * Get player statistics for detailed analysis
     */
    public function getPlayerStats(): array
    {
        if (!$this->isAvailable()) {
            return [
                'total_players' => 0,
                'active_players' => 0,
                'new_players_week' => 0,
                'retention_rate' => '0%',
            ];
        }

        $stats = $this->database->getServerStats();
        
        return [
            'total_players' => $stats['total_players'],
            'active_players' => $stats['unique_players_week'],
            'new_players_week' => $stats['new_players_week'],
            'retention_rate' => $this->calculateRetentionRate(),
        ];
    }

    private function calculateRetentionRate(): string
    {
        // Approximate retention: proportion of players who joined in the last week and played again
        try {
            $stats = $this->database->getServerStats();
            $newWeek = (int) ($stats['new_players_week'] ?? 0);
            $uniqueWeek = (int) ($stats['unique_players_week'] ?? 0);
            $total = max(1, (int) ($stats['total_players'] ?? 0));

            if ($newWeek <= 0) {
                return '0%';
            }

            // Heuristic fallback: returning players ~ unique - new (bounded)
            $returning = max(0, $uniqueWeek - $newWeek);
            $rate = ($returning / $newWeek) * 100;

            // If heuristic gives 0 due to data sparsity, fallback to unique/total
            if ($rate <= 0 && $uniqueWeek > 0) {
                $rate = min(100, ($uniqueWeek / $total) * 100);
            }

            return number_format($rate, 1) . '%';
        } catch (\Exception $e) {
            return '0%';
        }
    }

    private function getPlaceholderData(): array
    {
        return [
            'overview' => [
                'total_players' => 0,
                'unique_players_today' => 0,
                'unique_players_week' => 0,
                'unique_players_month' => 0,
                'average_playtime' => '0s',
                'total_playtime' => '0s',
                'peak_players' => 0,
                'new_players_today' => 0,
                'new_players_week' => 0,
            ],
            'top_players' => [],
            'activity_chart' => [],
            'recent_activity' => [],
        ];
    }

    private function getPlaceholderCards(): array
    {
        return [
            [
                'title' => 'Total Players',
                'value' => 'Setup Required',
                'icon' => 'people',
                'color' => 'gray'
            ],
            [
                'title' => 'Configure Plan',
                'value' => 'See Instructions',
                'icon' => 'settings',
                'color' => 'gray'
            ],
            [
                'title' => 'No Data',
                'value' => 'Waiting...',
                'icon' => 'hourglass_empty',
                'color' => 'gray'
            ],
            [
                'title' => 'Analytics',
                'value' => 'Coming Soon',
                'icon' => 'analytics',
                'color' => 'gray'
            ],
        ];
    }
}