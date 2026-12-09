<?php

namespace App\Services\Plan;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PlanDatabaseService
{
    protected $connection;

    public function __construct()
    {
        $this->connection = $this->createConnection();
    }

    private function createConnection()
    {
        try {
            return DB::connection('plan');
        } catch (\Exception $e) {
            // Fallback if connection fails
            return null;
        }
    }

    public function isConnected(): bool
    {
        try {
            $this->connection->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function hasData(): bool
    {
        if (!$this->isConnected()) {
            return false;
        }

        try {
            // Check if plan_users table exists and has data
            $count = $this->connection->table('plan_users')->count();
            return $count > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getConnection()
    {
        return $this->connection;
    }

    /**
     * Convert Minecraft color codes to HTML
     */
    private function parseMinecraftColors(string $text): string
    {
        // For very complex gradient names, let's extract just the text content
        // and apply a gradient effect instead of trying to parse every color code
        if (preg_match_all('/§x(?:§[0-9a-f]){6}§l?(.)/iu', $text, $matches)) {
            // This is a complex gradient name - extract letters and apply gradient
            $letters = implode('', $matches[1]);
            if (strlen($letters) > 0) {
                return '<span style="background: linear-gradient(45deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #feca57); 
                              -webkit-background-clip: text; 
                              -webkit-text-fill-color: transparent; 
                              background-clip: text; 
                              font-weight: bold; 
                              font-size: 1.1em;">' . $letters . '</span>';
            }
        }
        
        // Handle RGBirdflop hex format (&#rrggbb)
        $text = preg_replace_callback('/&#([0-9a-f]{6})/i', function($matches) {
            return '<span style="color: #' . strtoupper($matches[1]) . '">';
        }, $text);
        
        // Handle complete Minecraft hex colors (§x§r§r§g§g§b§b format)
        $text = preg_replace_callback('/§x(?:§[0-9a-f]){6}(?:§l)?/iu', function($matches) {
            preg_match_all('/§([0-9a-f])/i', $matches[0], $hexMatches);
            if (count($hexMatches[1]) >= 7) { // §x + 6 hex digits
                $hex = implode('', array_slice($hexMatches[1], 1, 6));
                if (strlen($hex) === 6) {
                    $bold = strpos($matches[0], '§l') !== false ? '<strong>' : '';
                    return $bold . '<span style="color: #' . strtoupper($hex) . '">';
                }
            }
            return '';
        }, $text);
        
        // Handle regular color codes
        $colors = [
            '0' => '#000000', '1' => '#0000AA', '2' => '#00AA00', '3' => '#00AAAA',
            '4' => '#AA0000', '5' => '#AA00AA', '6' => '#FFAA00', '7' => '#AAAAAA',
            '8' => '#555555', '9' => '#5555FF', 'a' => '#55FF55', 'b' => '#55FFFF',
            'c' => '#FF5555', 'd' => '#FF55FF', 'e' => '#FFFF55', 'f' => '#FFFFFF'
        ];
        
        foreach ($colors as $code => $color) {
            $text = str_replace('§' . $code, '<span style="color: ' . $color . '">', $text);
            $text = str_replace('§' . strtoupper($code), '<span style="color: ' . $color . '">', $text);
        }
        
        // Handle formatting codes
        $text = str_replace('§l', '<strong>', $text);
        $text = str_replace('§r', '</span>', $text);
        
        // Clean up any remaining § codes including incomplete hex sequences
        $text = preg_replace('/§[x0-9a-fk-or]/iu', '', $text);
        
        // Balance tags
        $openSpans = substr_count($text, '<span');
        $closeSpans = substr_count($text, '</span>');
        for ($i = $closeSpans; $i < $openSpans; $i++) {
            $text .= '</span>';
        }
        
        return $text;
    }

    /**
     * Get server statistics overview
     */
    public function getServerStats(): array
    {
        return Cache::remember('plan_server_stats', config('plan.cache_duration'), function () {
            try {
                if (!$this->hasData()) {
                    return $this->getEmptyStats();
                }

                $stats = [
                    'total_players' => $this->getTotalPlayers(),
                    'unique_players_today' => $this->getUniquePlayersToday(),
                    'unique_players_week' => $this->getUniquePlayersWeek(),
                    'unique_players_month' => $this->getUniquePlayersMonth(),
                    'average_playtime' => $this->getAveragePlaytime(),
                    'total_playtime' => $this->getTotalPlaytime(),
                    'peak_players' => $this->getPeakPlayers(),
                    'new_players_today' => $this->getNewPlayersToday(),
                    'new_players_week' => $this->getNewPlayersWeek(),
                ];

                return $stats;
            } catch (\Exception $e) {
                \Log::error('Plan database error: ' . $e->getMessage());
                \Log::error('Stack trace: ' . $e->getTraceAsString());
                return $this->getEmptyStats();
            }
        });
    }

    /**
     * Get top players by playtime
     */
    public function getTopPlayers(int $limit = 10): array
    {
        return Cache::remember("plan_top_players_{$limit}", config('plan.cache_duration'), function () use ($limit) {
            try {
                if (!$this->hasData()) {
                    return [];
                }

                return $this->connection->table('plan_users')
                    ->leftJoin('plan_user_info', 'plan_users.id', '=', 'plan_user_info.user_id')
                    ->leftJoin('plan_sessions', 'plan_users.id', '=', 'plan_sessions.user_id')
                    ->select([
                        'plan_users.name',
                        'plan_users.uuid',
                        'plan_users.registered',
                        DB::raw('MAX(plan_sessions.session_end) as last_seen'),
                        DB::raw('SUM(CASE WHEN plan_sessions.session_end > 0 
                                      THEN plan_sessions.session_end - plan_sessions.session_start 
                                      ELSE 0 END) as total_playtime'),
                        DB::raw('COUNT(plan_sessions.id) as session_count')
                    ])
                    ->groupBy('plan_users.id', 'plan_users.name', 'plan_users.uuid', 'plan_users.registered')
                    ->orderBy('total_playtime', 'desc')
                    ->limit($limit)
                    ->get()
                    ->map(function ($player) {
                        $playtimeMs = (int) ($player->total_playtime ?? 0);
                        $playtimeSeconds = (int) round($playtimeMs / 1000); // Convert from milliseconds to seconds
                        
                        // Get primary group for this player
                        $primaryGroup = $this->getUserPrimaryGroup($player->uuid);
                        
                        // Get additional extension data
                        $extensionData = $this->getUserExtensionData($player->uuid);
                        
                        return [
                            'name' => $player->name,
                            'uuid' => $player->uuid,
                            'playtime' => $this->formatPlaytime($playtimeSeconds),
                            'playtime_seconds' => $playtimeSeconds,
                            'session_count' => $player->session_count ?? 0,
                            'registered' => $player->registered ? Carbon::parse($player->registered / 1000) : null,
                            'last_seen' => $player->last_seen ? Carbon::parse($player->last_seen / 1000) : null,
                            'primary_group' => $primaryGroup ?: 'default',
                            'balance' => $extensionData['balance']['value'] ?? 0,
                            'join_version' => $extensionData['protocolVersion']['value'] ?? 'Unknown',
                            'extension_data' => $extensionData,
                        ];
                    })
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    /**
     * Get user extension data (LuckPerms, Balance, etc.)
     */
    public function getUserExtensionData(string $uuid): array
    {
        // Cache extension data for 10 minutes to improve performance
        return Cache::remember("plan_user_extension_data_{$uuid}", 600, function () use ($uuid) {
            try {
                // Get extension values
                $extensionValues = $this->connection->table('plan_extension_user_values as v')
                    ->join('plan_extension_providers as p', 'v.provider_id', '=', 'p.id')
                    ->where('v.uuid', $uuid)
                    ->select([
                        'p.name as provider_name',
                        'p.text as display_name',
                        'v.string_value',
                        'v.component_value',
                        'v.double_value',
                        'v.long_value',
                        'v.boolean_value'
                    ])
                    ->get();

                // Get table values (for LuckPerms groups)
                $tableValues = $this->connection->table('plan_extension_user_table_values as tv')
                    ->join('plan_extension_tables as t', 'tv.table_id', '=', 't.id')
                    ->where('tv.uuid', $uuid)
                    ->select([
                        't.name as table_name',
                        'tv.col_1_value',
                        'tv.col_2_value',
                        'tv.col_3_value',
                        'tv.col_4_value'
                    ])
                    ->get();

                $result = [];

                // Process extension values
                foreach ($extensionValues as $value) {
                    $finalValue = $value->string_value ?? 
                                 $value->component_value ?? 
                                 $value->double_value ?? 
                                 $value->long_value ?? 
                                 $value->boolean_value;

                    if ($finalValue !== null && $finalValue !== '') {
                        $result[$value->provider_name] = [
                            'display_name' => $value->display_name,
                            'value' => $finalValue
                        ];
                    }
                }

                // Process table values (LuckPerms groups)
                foreach ($tableValues as $tableValue) {
                    if ($tableValue->table_name === 'luckperms_table' && $tableValue->col_1_value === 'primarygroup') {
                        $primaryGroup = trim($tableValue->col_2_value, '[]');
                        $result['primary_group'] = [
                            'display_name' => 'Primary Group',
                            'value' => $primaryGroup
                        ];
                    }
                }

                return $result;
            } catch (\Exception $e) {
                \Log::error('Failed to get user extension data: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get primary group for a user
     */
    public function getUserPrimaryGroup(string $uuid): ?string
    {
        try {
            $result = $this->connection->table('plan_extension_user_table_values as tv')
                ->join('plan_extension_tables as t', 'tv.table_id', '=', 't.id')
                ->where('tv.uuid', $uuid)
                ->where('t.name', 'luckperms_table')
                ->where('tv.col_1_value', 'primarygroup')
                ->value('tv.col_2_value');

            if ($result) {
                // Handle different formats: [default], "default", default
                $cleaned = trim($result, '[]"');
                return $cleaned ?: null;
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get comprehensive player statistics for modal display
     */
    public function getPlayerDetailedStats(string $uuid): array
    {
        // Cache the detailed stats for 15 minutes to improve performance
        return Cache::remember("plan_player_detailed_stats_{$uuid}", 900, function () use ($uuid) {
            try {
                if (!$this->connection) {
                    return [];
                }

                // Basic player info
                $player = $this->connection->table('plan_users')
                    ->where('uuid', $uuid)
                    ->first();

                if (!$player) {
                    return [];
                }

                // Get additional user info
                $userInfo = $this->connection->table('plan_user_info')
                    ->where('user_id', $player->id)
                    ->first();

                // Session statistics (including ongoing sessions)
                $sessions = $this->connection->table('plan_sessions')
                    ->where('user_id', $player->id)
                    ->select([
                        'session_start',
                        'session_end',
                        'afk_time',
                        'mob_kills',
                        'deaths'
                    ])
                    ->get();

                // Calculate session stats
                $totalPlaytime = 0;
                $totalAfkTime = 0;
                $sessionLengths = [];
                $totalMobKills = 0;
                $totalDeaths = 0;

                foreach ($sessions as $session) {
                    // Handle ongoing sessions (session_end = 0) by using current time
                    $sessionEnd = $session->session_end > 0 ? $session->session_end : time() * 1000;
                    $sessionLength = ($sessionEnd - $session->session_start) / 1000; // Convert to seconds
                    
                    // Only count completed sessions for total playtime
                    if ($session->session_end > 0) {
                        $totalPlaytime += $sessionLength;
                        $totalAfkTime += ($session->afk_time ?? 0) / 1000;
                        $sessionLengths[] = $sessionLength;
                    }
                    
                    // Count mob kills and deaths from all sessions (including ongoing)
                    $totalMobKills += $session->mob_kills ?? 0;
                    $totalDeaths += $session->deaths ?? 0;
                }

                $totalActiveTime = $totalPlaytime - $totalAfkTime;
                $sessionCount = count($sessions);

                // Get extension data
                $extensionData = $this->getUserExtensionData($uuid);

                // Get ping data
                $pings = $this->connection->table('plan_ping')
                    ->where('user_id', $player->id)
                    ->select(['date', 'max_ping', 'min_ping', 'avg_ping'])
                    ->orderBy('date', 'desc')
                    ->limit(100)
                    ->get();

                $avgPing = $pings->avg('avg_ping') ?? 0;
                $bestPing = $pings->min('min_ping') ?? 0;
                $worstPing = $pings->max('max_ping') ?? 0;

                // Get nicknames
                $nicknames = $this->connection->table('plan_nicknames')
                    ->where('uuid', $uuid)
                    ->select(['nickname', 'last_used'])
                    ->orderBy('last_used', 'desc')
                    ->get();

                // Get join addresses
                $joinAddresses = $this->connection->table('plan_sessions as s')
                    ->join('plan_join_address as ja', 's.join_address_id', '=', 'ja.id')
                    ->where('s.user_id', $player->id)
                ->select(['ja.join_address', DB::raw('MAX(s.session_end) as last_used')])
                ->groupBy('ja.join_address')
                ->orderBy('last_used', 'desc')
                ->get();

                // Calculate activity index (sessions in last 30 days / 30)
                $recentSessions = $this->connection->table('plan_sessions')
                    ->where('user_id', $player->id)
                    ->where('session_start', '>', (time() - 30 * 24 * 3600) * 1000)
                    ->count();
                
                $activityIndex = $recentSessions > 0 ? min(1.0, $recentSessions / 30) : 0;

                return [
                    'basic_info' => [
                        'name' => $player->name,
                        'uuid' => $player->uuid,
                        'registered' => $player->registered ? Carbon::parse($player->registered / 1000) : null,
                        'times_kicked' => $player->times_kicked ?? 0,
                        'opped' => $userInfo->opped ?? false,
                        'banned' => $userInfo->banned ?? false,
                    ],
                    'session_stats' => [
                        'total_playtime' => $this->formatPlaytime($totalPlaytime),
                        'total_playtime_seconds' => $totalPlaytime,
                        'total_active' => $this->formatPlaytime($totalActiveTime),
                        'total_afk' => $this->formatPlaytime($totalAfkTime),
                        'session_count' => $sessionCount,
                        'longest_session' => $sessionCount > 0 ? $this->formatPlaytime(max($sessionLengths)) : '0s',
                        'median_session' => $sessionCount > 0 ? $this->formatPlaytime($this->calculateMedian($sessionLengths)) : '0s',
                        'activity_index' => round($activityIndex, 2),
                        'activity_status' => $activityIndex >= 0.5 ? 'Active' : 'Inactive',
                    ],
                    'combat_stats' => [
                        'player_kills' => 0, // Plan doesn't track PvP kills by default
                        'mob_kills' => $totalMobKills,
                        'deaths' => $totalDeaths,
                    ],
                    'network_stats' => [
                        'average_ping' => round($avgPing, 2),
                        'best_ping' => $bestPing,
                        'worst_ping' => $worstPing,
                        'last_seen' => $sessions->isNotEmpty() ? Carbon::parse(max(array_column($sessions->toArray(), 'session_end')) / 1000) : null,
                    ],
                    'nicknames' => $nicknames->map(function ($nick) {
                        return [
                            'nickname' => $this->parseMinecraftColors($nick->nickname),
                            'nickname_raw' => $nick->nickname,
                            'last_seen' => Carbon::parse($nick->last_used / 1000),
                        ];
                    })->toArray(),
                    'join_addresses' => $joinAddresses->map(function ($ja) {
                        return [
                            'address' => $ja->join_address,
                            'last_used' => Carbon::parse($ja->last_used / 1000),
                        ];
                    })->toArray(),
                    'extension_data' => $extensionData,
                    'favorite_server' => $joinAddresses->first()->join_address ?? 'Unknown',
                ];
            } catch (\Exception $e) {
                \Log::error('Failed to get detailed player stats: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Calculate median of an array
     */
    private function calculateMedian(array $values): float
    {
        if (empty($values)) return 0;
        
        sort($values);
        $count = count($values);
        $middle = (int) floor($count / 2);
        
        if ($count % 2 == 0) {
            return ($values[$middle - 1] + $values[$middle]) / 2;
        } else {
            return (float) $values[$middle];
        }
    }

    /**
     * Get player activity data for charts
     */
    public function getPlayerActivity(int $days = 30): array
    {
        return Cache::remember("plan_activity_{$days}", config('plan.cache_duration'), function () use ($days) {
            try {
                if (!$this->hasData()) {
                    return [];
                }

                $startDate = Carbon::now()->subDays($days);
                
                return $this->connection->table('plan_sessions')
                    ->select([
                        DB::raw('DATE(session_start) as date'),
                        DB::raw('COUNT(DISTINCT user_id) as unique_players'),
                        DB::raw('COUNT(*) as total_sessions'),
                        DB::raw('SUM(session_end - session_start) as total_playtime')
                    ])
                    ->where('session_start', '>=', $startDate->timestamp * 1000) // Plan uses milliseconds
                    ->groupBy(DB::raw('DATE(session_start)'))
                    ->orderBy('date')
                    ->get()
                    ->map(function ($day) {
                        return [
                            'date' => $day->date,
                            'players' => $day->unique_players, // Fix for template compatibility
                            'unique_players' => $day->unique_players,
                            'total_sessions' => $day->total_sessions,
                            // day->total_playtime is in milliseconds; convert to seconds before formatting
                            'total_playtime' => $this->formatPlaytime((int) round(($day->total_playtime ?? 0) / 1000)),
                        ];
                    })
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    private function getTotalPlayers(): int
    {
        return $this->connection->table('plan_users')->count();
    }

    private function getUniquePlayersToday(): int
    {
        $today = Carbon::today()->timestamp * 1000;
        return $this->connection->table('plan_sessions')
            ->where('session_start', '>=', $today)
            ->distinct('user_id')
            ->count('user_id');
    }

    private function getUniquePlayersWeek(): int
    {
        $weekAgo = Carbon::now()->subWeek()->timestamp * 1000;
        return $this->connection->table('plan_sessions')
            ->where('session_start', '>=', $weekAgo)
            ->distinct('user_id')
            ->count('user_id');
    }

    private function getUniquePlayersMonth(): int
    {
        $monthAgo = Carbon::now()->subMonth()->timestamp * 1000;
        return $this->connection->table('plan_sessions')
            ->where('session_start', '>=', $monthAgo)
            ->distinct('user_id')
            ->count('user_id');
    }

    private function getAveragePlaytime(): string
    {
        // Calculate average playtime from sessions
        $totalTimeMs = $this->connection->table('plan_sessions')
            ->sum(DB::raw('(session_end - session_start)'));
        $totalSessions = $this->connection->table('plan_sessions')->count();
        
        if ($totalSessions == 0) {
            return '0s';
        }
        // Convert milliseconds to seconds before formatting
        $avgSeconds = (int) round(($totalTimeMs / max(1, $totalSessions)) / 1000);
        return $this->formatPlaytime($avgSeconds);
    }

    private function getTotalPlaytime(): string
    {
        // Calculate total playtime from sessions
        $totalMs = $this->connection->table('plan_sessions')
            ->sum(DB::raw('(session_end - session_start)'));
        // Convert milliseconds to seconds before formatting
        return $this->formatPlaytime((int) round(($totalMs ?? 0) / 1000));
    }

    private function getPeakPlayers(): int
    {
        try {
            return $this->connection->table('plan_tps')
                ->max('players_online') ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getNewPlayersToday(): int
    {
        $today = Carbon::today();
        return $this->connection->table('plan_user_info')
            ->where('registered', '>=', $today->timestamp * 1000)
            ->count();
    }

    private function getNewPlayersWeek(): int
    {
        $weekAgo = Carbon::now()->subWeek();
        return $this->connection->table('plan_user_info')
            ->where('registered', '>=', $weekAgo->timestamp * 1000)
            ->count();
    }

    private function formatPlaytime(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        
        $minutes = floor($seconds / 60);
        if ($minutes < 60) {
            return $minutes . 'm ' . ($seconds % 60) . 's';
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

    /**
     * Get recent player activity (joins/leaves)
     */
    public function getRecentActivity(int $limit = 10): array
    {
        return Cache::remember("plan_recent_activity_{$limit}", config('plan.cache_duration'), function () use ($limit) {
            try {
                if (!$this->hasData()) {
                    return [];
                }

                return $this->connection->table('plan_sessions')
                    ->join('plan_users', 'plan_sessions.user_id', '=', 'plan_users.id')
                    ->select([
                        'plan_users.name',
                        'plan_users.uuid',
                        'plan_sessions.session_start',
                        'plan_sessions.session_end',
                        DB::raw('(plan_sessions.session_end - plan_sessions.session_start) as duration')
                    ])
                    ->orderBy('plan_sessions.session_start', 'desc')
                    ->limit($limit)
                    ->get()
                    ->map(function ($session) {
                        return [
                            'name' => $session->name,
                            'uuid' => $session->uuid,
                            'joined_at' => Carbon::createFromTimestamp($session->session_start / 1000)->format('M j, H:i'),
                            'left_at' => $session->session_end > 0 ? Carbon::createFromTimestamp($session->session_end / 1000)->format('H:i') : 'Online',
                            'duration' => $this->formatPlaytime(($session->duration ?? 0) / 1000),
                            'is_online' => $session->session_end == 0,
                        ];
                    })
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    /**
     * Get server performance metrics
     */
    public function getServerPerformance(): array
    {
        return Cache::remember('plan_server_performance', config('plan.cache_duration'), function () {
            try {
                if (!$this->hasData()) {
                    return [];
                }

                $latest = $this->connection->table('plan_tps')
                    ->orderBy('date', 'desc')
                    ->first();

                if (!$latest) {
                    return [];
                }

                return [
                    'tps' => round($latest->tps, 1),
                    'cpu_usage' => round($latest->cpu_usage, 1),
                    'ram_usage' => $this->formatBytes($latest->ram_usage),
                    'players_online' => $latest->players_online,
                    'entities' => number_format($latest->entities),
                    'chunks_loaded' => number_format($latest->chunks_loaded),
                    'free_disk_space' => $this->formatBytes($latest->free_disk_space),
                    'last_updated' => Carbon::createFromTimestamp($latest->date / 1000)->diffForHumans(),
                ];
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    /**
     * Get playtime leaderboard
     */
    public function getPlaytimeLeaderboard(int $limit = 15): array
    {
        return Cache::remember("plan_playtime_leaderboard_{$limit}", config('plan.cache_duration'), function () use ($limit) {
            try {
                if (!$this->hasData()) {
                    return [];
                }

                return $this->connection->table('plan_users')
                    ->join('plan_sessions', 'plan_users.id', '=', 'plan_sessions.user_id')
                    ->select([
                        'plan_users.name',
                        'plan_users.uuid',
                        DB::raw('SUM(plan_sessions.session_end - plan_sessions.session_start) as total_playtime'),
                        DB::raw('COUNT(plan_sessions.id) as session_count'),
                        DB::raw('MAX(plan_sessions.session_start) as last_seen')
                    ])
                    ->where('plan_sessions.session_end', '>', 0) // Only completed sessions
                    ->groupBy('plan_users.id', 'plan_users.name', 'plan_users.uuid')
                    ->orderBy('total_playtime', 'desc')
                    ->limit($limit)
                    ->get()
                    ->map(function ($player, $index) {
                        $totalMs = (int) ($player->total_playtime ?? 0);
                        $totalSeconds = (int) round($totalMs / 1000);
                        return [
                            'rank' => $index + 1,
                            'name' => $player->name,
                            'uuid' => $player->uuid,
                            'total_playtime' => $this->formatPlaytime($totalSeconds),
                            'session_count' => $player->session_count,
                            'last_seen' => Carbon::createFromTimestamp($player->last_seen / 1000)->diffForHumans(),
                            'playtime_hours' => round($totalSeconds / 3600, 1),
                        ];
                    })
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes == 0) return '0 B';
        
        $k = 1024;
        $sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = floor(log($bytes) / log($k));
        
        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }

    private function getEmptyStats(): array
    {
        return [
            'total_players' => 0,
            'unique_players_today' => 0,
            'unique_players_week' => 0,
            'unique_players_month' => 0,
            'average_playtime' => '0s',
            'total_playtime' => '0s',
            'peak_players' => 0,
            'new_players_today' => 0,
            'new_players_week' => 0,
        ];
    }
}