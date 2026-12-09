<?php

namespace App\Http\Controllers;

use App\Models\{Server, ServerStat, Topic, Post, User, Forum, Achievement};
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __invoke()
    {
        // Cache heavy statistics for 10 minutes for better performance
        $stats = Cache::remember('home_stats', 600, function() {
            // Use more efficient queries with raw SQL
            $playersOnline = \DB::table('server_stats as ss1')
                ->whereRaw('ss1.queried_at = (SELECT MAX(queried_at) FROM server_stats ss2 WHERE ss2.server_id = ss1.server_id)')
                ->where('is_online', true)
                ->sum('players') ?? 0;
            
            $onlineServers = \DB::table('server_stats as ss1')
                ->whereRaw('ss1.queried_at = (SELECT MAX(queried_at) FROM server_stats ss2 WHERE ss2.server_id = ss1.server_id)')
                ->where('is_online', true)
                ->count() ?? 0;
            
            return [
                'servers' => Cache::remember('total_servers', 1800, fn() => Server::count()),
                'players' => $playersOnline,
                'members' => Cache::remember('total_users', 1800, fn() => User::count()),
                'posts' => Cache::remember('total_posts', 900, fn() => Post::count()),
                'online_servers' => $onlineServers,
                'topics' => Cache::remember('total_topics', 900, fn() => Topic::count()),
                'achievements' => Cache::remember('total_achievements', 3600, fn() => Achievement::count()),
                'online_users' => User::where('last_seen', '>=', now()->subMinutes(15))->count()
            ];
        });
        
        // Much more efficient activity data - cache for 15 minutes, use 4-hour intervals
        $activityData = Cache::remember('home_activity_24h', 900, function() {
            $data = [];
            for ($i = 20; $i >= 0; $i -= 4) {
                $hour = now()->subHours($i)->format('H');
                $periodStart = now()->subHours($i + 4)->startOfHour();
                $periodEnd = now()->subHours($i)->endOfHour();
            
                // Use aggregated query for better performance
                $stats = \DB::table('server_stats')
                    ->whereBetween('queried_at', [$periodStart, $periodEnd])
                    ->selectRaw('AVG(players) as avg_players, COUNT(CASE WHEN is_online = 1 THEN 1 END) as online_count')
                    ->first();
                
                $data[] = [
                    'hour' => $hour,
                    'players' => $stats ? round($stats->avg_players) : 0,
                    'servers' => $stats ? $stats->online_count : 0
                ];
            }
            return $data;
        });
        
        // Get active servers from recent stats - much faster
        $activeServers = Server::with(['latestStat'])
            ->whereHas('latestStat', function($q) {
                $q->where('is_online', true)
                  ->where('queried_at', '>=', now()->subMinutes(10));
            })
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();
            
        // Recent forum posts - cache for 5 minutes
        $recentPosts = Cache::remember('home_recent_posts', 300, function() {
            return Post::with(['user:id,name,avatar', 'topic:id,title', 'topic.forum:id,name'])
                ->select('id', 'content', 'user_id', 'topic_id', 'created_at')
                ->latest()
                ->take(5)
                ->get();
        });
            
        // New members - cache for 5 minutes
        $newMembers = Cache::remember('home_new_members', 300, function() {
            return User::select('id', 'name', 'avatar', 'created_at')
                ->latest()
                ->take(5)
                ->get();
        });
            
        // Top contributors - cache for 10 minutes
        $topContributors = Cache::remember('home_top_contributors', 600, function() {
            return User::withCount(['posts' => function($query) {
                    $query->where('created_at', '>=', now()->subDays(30));
                }])
                ->having('posts_count', '>', 0)
                ->orderByDesc('posts_count')
                ->take(5)
                ->get();
        });
            
        // Game type distribution - cache for 30 minutes
        $gameTypes = Cache::remember('home_game_types', 1800, function() {
            return Server::select('game_type')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('game_type')
                ->get()
                ->pluck('count', 'game_type');
        });

        return view('welcome', compact(
            'stats', 
            'activeServers', 
            'recentPosts', 
            'newMembers', 
            'topContributors',
            'activityData',
            'gameTypes'
        ));
    }
}
