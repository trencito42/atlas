<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Server;

class ProfilePublicController extends Controller
{
    public function show($username)
    {
        // Handle numeric IDs or statuses with #status-X pattern in URL
        if (is_numeric($username) || preg_match('/#status-\d+$/', request()->url())) {
            $id = is_numeric($username) ? $username : substr($username, 0, strpos($username, '#'));
            $user = User::findOrFail($id);
            // If ID was used, redirect to proper username URL
            if ($user && $user->name !== $username) {
                return redirect()->route('profile.public', $user->name . (strpos(request()->url(), '#') ? substr(request()->url(), strpos(request()->url(), '#')) : ''));
            }
        } else {
            $user = User::where('name', $username)->firstOrFail();
        }
        $user->loadCount(['posts', 'topics', 'achievements']);
        $user->load([
            'achievements' => function($query) {
                $query->orderBy('user_achievements.awarded_at', 'desc');
            },
            'badges' => function($q) { $q->orderBy('name'); },
            'level'
        ]);
        // Attach recent posts (latest 5) with topic for display
        $user->setRelation('recentPosts', $user->posts()->with('topic')->latest()->take(5)->get());

        // SourceBans++ ban history
        $sbRepo = new \App\Services\Sourcebans\SourcebansRepository();
        $banHistory = [];
        if (!empty($user->steam_id) && $sbRepo->isConfigured()) {
            $banHistory = $sbRepo->banHistoryForSteam64((string) $user->steam_id, 25);
        }

                // CS2 aggregated stats
        $cs2Stats = [];
        $cs2Servers = Server::where('game_type', 'cs2')->get();
        if (!empty($user->steam_id)) {
            try {
                $csrepo = new \App\Services\Cs2Plugin\Cs2PluginRepository();
                $cs2Stats = $csrepo->aggregateUserStats((string) $user->steam_id, $cs2Servers);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to fetch CS2 stats', ['error'=>$e->getMessage()]);
            }
        }
        
        // CS 1.6 aggregated stats
        $cs16Stats = [];
        $cs16Servers = Server::where('game_type', 'cs16')->get();
        $cs16ServerStats = [];
        
        if (!empty($user->steam_id)) {
            try {
                $cs16repo = new \App\Services\Cs16Plugin\Cs16PluginRepository();
                $cs16Stats = $cs16repo->aggregateUserStats((string) $user->steam_id, $cs16Servers);
                
                // Get server-specific stats
                foreach ($cs16Servers as $server) {
                    $stats = $cs16repo->getPlayerStats($server, (string) $user->steam_id);
                    if ($stats) {
                        $cs16ServerStats[$server->id] = [
                            'server' => $server,
                            'stats' => $stats
                        ];
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed to fetch CS16 stats', ['error'=>$e->getMessage()]);
            }
        }

        // Steam profile enrichments
        $steam = [];
        if (!empty($user->steam_id)) {
            // Always set at least the basic steam data if steam_id exists, even if API is not available
            $steam = [
                'steam_id' => $user->steam_id,
                'profile_url' => $user->steam_profile_url,
                'username' => $user->steam_username,
                'has_steam_id' => true,
                'summary' => [],
                'recent_games' => [],
                'level' => 0,
                'xp' => [
                    'player_xp' => 0,
                    'xp_to_next' => 0,
                    'xp_in_level' => 0,
                ],
                'owned' => [],
                'badges' => [],
                'years_of_service' => null,
            ];
            
            // Try to enrich with Steam API data if available
            $steamApi = new \App\Services\SteamWebApiService();
            $summary = $steamApi->getProfileSummary((string) $user->steam_id);
            $recent = $steamApi->getRecentlyPlayed((string) $user->steam_id, 3);
            $levelXp = $steamApi->getLevelAndXP((string) $user->steam_id);
            $ownedSummary = $steamApi->getOwnedGamesSummary((string) $user->steam_id);
            $badges = $steamApi->getBadges((string) $user->steam_id);

            $years = null;
            if (!empty($summary['timecreated'])) {
                $years = now()->diffInYears(\Carbon\Carbon::createFromTimestamp($summary['timecreated']));
            }

            if (!empty($summary) || !empty($recent) || !empty($levelXp) || !empty($ownedSummary) || !empty($badges)) {
                $steam = [
                    'steam_id' => $user->steam_id,
                    'profile_url' => $user->steam_profile_url,
                    'username' => $user->steam_username,
                    'has_steam_id' => true,
                    'has_api_data' => true,
                    'summary' => $summary,
                    'recent_games' => $recent,
                    'level' => $levelXp['level'] ?? 0,
                    'xp' => [
                        'player_xp' => $levelXp['player_xp'] ?? 0,
                        'xp_to_next' => $levelXp['xp_to_next'] ?? 0,
                        'xp_in_level' => $levelXp['xp_in_level'] ?? 0,
                    ],
                    'owned' => $ownedSummary,
                    'badges' => $badges,
                    'years_of_service' => $years,
                ];
            }
        }

        // Minecraft profile - Load basic info only, detailed stats via AJAX for better performance
        $minecraft = [];
        if (!empty($user->minecraft_uuid)) {
            $minecraft = [
                'minecraft_uuid' => $user->minecraft_uuid,
                'minecraft_username' => $user->minecraft_username,
                'linked_at' => $user->minecraft_linked_at,
                'has_minecraft' => true,
                'basic_info_only' => true, // Flag to indicate lazy loading needed
            ];
        }

        // Status updates feed (user-specific)
        $statusUpdates = \App\Models\StatusUpdate::with(['user','replies.user'])
            ->where('user_id', $user->id)
            ->latest()->take(10)->get();

        // Mark which statuses are liked by the authenticated user to render proper UI state
        $likedBy = [];
        if (auth()->check() && $statusUpdates->isNotEmpty()) {
            $likedBy = \App\Models\StatusUpdateLike::where('user_id', auth()->id())
                ->whereIn('status_update_id', $statusUpdates->pluck('id'))
                ->pluck('status_update_id')
                ->all();
        }
        $statusUpdates->each(function($s) use ($likedBy) {
            $s->liked_by_me = in_array($s->id, $likedBy, true);
        });
        
        // Check if user is currently playing on a server - check both mechanisms (cache and DB)
        $currentlyPlaying = null;
        
        // First check cache-based playing_server attribute
        $playingServer = $user->playing_server_fresh;
        
        if ($playingServer) {
            $currentlyPlaying = [
                'server' => $playingServer,
                'last_seen' => now()
            ];
        }
        
        // If not found in cache, check ServerPresence records
        if (!$currentlyPlaying) {
            $onlinePresence = \App\Models\ServerPresence::where('user_id', $user->id)
                ->where('is_online', true)
                ->with('server')
                ->first();
            
            if ($onlinePresence) {
                $currentlyPlaying = [
                    'server' => $onlinePresence->server,
                    'last_seen' => $onlinePresence->last_seen_at
                ];
            }
        }
        
        // Get user's server gaming history
        $serverHistory = \App\Models\ServerPresence::where('user_id', $user->id)
            ->with('server')
            ->orderBy('last_seen_at', 'desc')
            ->get()
            ->groupBy('server_id')
            ->map(function($items) {
                $firstItem = $items->first();
                return [
                    'server' => $firstItem->server,
                    'first_seen' => $items->min('first_seen_at'),
                    'last_seen' => $items->max('last_seen_at'),
                    'is_online' => $items->contains('is_online', true),
                    'total_visits' => $items->count()
                ];
            })
            ->values();

        return view('profile.public', [
            'user' => $user,
            'banHistory' => $banHistory,
            'cs2Stats' => $cs2Stats,
            'cs16Stats' => $cs16Stats,
            'cs16ServerStats' => $cs16ServerStats,
            'steam' => $steam,
            'minecraft' => $minecraft,
            'statusUpdates' => $statusUpdates,
            'currentlyPlaying' => $currentlyPlaying,
            'serverHistory' => $serverHistory,
        ]);
    }
    
    /**
     * Fetch Minecraft stats for a user via AJAX
     */
    public function getMinecraftStats($username)
    {
        // Find user by username
        $user = User::where('name', $username)->firstOrFail();
        
        // Minecraft stats
        $minecraft = [];
        try {
            // If Plan is configured, get stats from it
            if (!empty($user->minecraft_uuid)) {
                $planService = new \App\Services\Plan\PlanDatabaseService();
                $detailedStats = $planService->getPlayerDetailedStats($user->minecraft_uuid);
                
                if (!empty($detailedStats)) {
                    $minecraft = [
                        'minecraft_uuid' => $user->minecraft_uuid,
                        'minecraft_username' => $user->minecraft_username,
                        'linked_at' => $user->minecraft_linked_at,
                        'has_minecraft' => true,
                        'stats' => $detailedStats
                    ];
                } else {
                    // Basic info even if no stats available
                    $minecraft = [
                        'minecraft_uuid' => $user->minecraft_uuid,
                        'minecraft_username' => $user->minecraft_username,
                        'linked_at' => $user->minecraft_linked_at,
                        'has_minecraft' => true,
                        'stats' => []
                    ];
                }
            } elseif (!empty($user->minecraft_username)) {
                // Basic info from our DB if Plan not available
                $minecraft = [
                    'minecraft_username' => $user->minecraft_username,
                    'minecraft_uuid' => $user->minecraft_uuid,
                    'linked_at' => $user->minecraft_linked_at,
                    'has_minecraft' => true,
                    'stats' => []
                ];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to fetch Minecraft stats', ['error' => $e->getMessage()]);
        }
        
        return response()->json([
            'minecraft' => $minecraft
        ]);
    }
}
