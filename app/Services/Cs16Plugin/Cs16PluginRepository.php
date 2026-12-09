<?php

namespace App\Services\Cs16Plugin;

use App\Models\Server;
use App\Models\User;
use App\Support\SteamIdConverter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Cs16PluginRepository
{
    /**
     * Determine if server has CS16 UltimateStats plugin DB configured.
     */
    public function isConfigured(Server $server): bool
    {
        return $server->game_type === 'cs16'
            && filled($server->cs16_db_host)
            && filled($server->cs16_db_database)
            && filled($server->cs16_db_username)
            && filled($server->cs16_db_password);
    }

    /**
     * Get a dynamic connection name for the given server.
     */
    protected function connectionName(Server $server): string
    {
        return 'cs16_stats_' . $server->id;
    }

    /**
     * Ensure a dynamic DB connection exists for this server.
     * Returns the connection name or null on failure.
     */
    public function prepareConnection(Server $server): ?string
    {
        if (!$this->isConfigured($server)) {
            return null;
        }

        $name = $this->connectionName($server);

        // Create dynamic DB connection if doesn't exist
        config(['database.connections.'.$name => [
            'driver' => 'mysql',
            'host' => $server->cs16_db_host,
            'port' => $server->cs16_db_port ?: 3306,
            'database' => $server->cs16_db_database,
            'username' => $server->cs16_db_username,
            'password' => $server->cs16_db_password,
            'unix_socket' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false, // CS 1.6 plugins often use older MySQL syntax
            'engine' => null,
        ]]);

        try {
            // Test connection
            DB::connection($name)->getPdo();
            return $name;
        } catch (\Throwable $e) {
            Log::error('CS16 DB connection failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get player stats by Steam ID (any format)
     * 
     * @param Server $server The server to query
     * @param string $steamId Steam ID in any format (Steam2, Steam3, Steam64)
     * @return array|null Player stats or null if not found/error
     */
    public function getPlayerStats(Server $server, string $steamId): ?array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return null;

        // Convert to different steam ID formats to try all possible matches
        $formats = SteamIdConverter::getAllFormats($steamId);
        if (!$formats) return null;
        
        $tblStats = $server->cs16_tbl_stats ?: 'ultimate_stats';
        
        try {
            // Query for the player's stats using any of the ID formats
            $query = DB::connection($conn)->table($tblStats)
                ->where('steamid', $formats['steam2']);

            $stats = $query->first();
            if (!$stats) return null;
            
            // Add weapon stats if available
            $weapons = $this->getPlayerWeaponStats($server, $formats['steam2']);
            
            // Calculate additional metrics
            $totalShots = 0;
            $totalHits = 0;
            
            foreach ($weapons as $weapon) {
                $totalShots += $weapon->shots;
                $totalHits += $weapon->hits;
            }
            
            $accuracy = $totalShots > 0 ? round(($totalHits / $totalShots) * 100, 1) : 0;
            
            // Get player rank
            $rankQuery = DB::connection($conn)->table($tblStats)
                ->where('kills', '>', $stats->kills ?? 0)
                ->count();
            $playerRank = $rankQuery + 1; // Add 1 because ranks start at 1, not 0
            
            // Get total number of players
            $totalPlayers = DB::connection($conn)->table($tblStats)->count();
            
            // Return formatted player stats
            return [
                'steamid' => $formats['steam64'],
                'steamid2' => $formats['steam2'],
                'name' => $stats->name ?? 'Unknown',
                'kills' => $stats->kills ?? 0,
                'deaths' => $stats->deaths ?? 0,
                'kd' => $stats->deaths > 0 ? round($stats->kills / $stats->deaths, 2) : $stats->kills,
                'headshots' => $stats->hs_kills ?? 0,
                'hs_percent' => $stats->kills > 0 ? round(($stats->hs_kills / $stats->kills) * 100, 1) : 0,
                'shots' => $stats->shots ?? 0,
                'hits' => $stats->hits ?? 0,
                'accuracy' => $accuracy,
                'assists' => $stats->assists ?? 0,
                'damages' => $stats->damage ?? 0, 
                'score' => $stats->skill ?? 0,
                'rank' => $playerRank,
                'total_players' => $totalPlayers,
                'skill' => $stats->skill ?? 0,
                'playtime' => $stats->time ?? 0,
                'rounds_tr' => $stats->wins_t ?? 0,
                'rounds_ct' => $stats->wins_ct ?? 0,
                'bombs_planted' => $stats->planted ?? 0,
                'bombs_defused' => $stats->defused ?? 0,
                'weapons' => $weapons,
                'maps' => $this->getPlayerMapStats($server, $formats['steam2']),
                'last_connect' => $stats->last_visit ?? $stats->lastconnect ?? null
            ];
        } catch (\Throwable $e) {
            Log::error('CS16 getPlayerStats failed', [
                'server_id' => $server->id, 
                'steam_id' => $steamId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
    
    /**
     * Get player weapon stats
     */
    public function getPlayerWeaponStats(Server $server, string $steamId2): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        // Get the weapons table name
        $tblWeapons = $server->cs16_tbl_weapons ?: 'ultimate_stats_weapons';
        
        try {
            // Check if the table exists
            $tables = DB::connection($conn)->select('SHOW TABLES');
            $tableField = 'Tables_in_' . $server->cs16_db_database;
            $weaponsTableExists = false;
            
            foreach ($tables as $table) {
                if ($table->$tableField === $tblWeapons) {
                    $weaponsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_stats_weapons' && $tblWeapons !== 'ultimate_stats_weapons') {
                    $tblWeapons = 'ultimate_stats_weapons';
                    $weaponsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_weapons' && $tblWeapons !== 'ultimate_weapons') {
                    $tblWeapons = 'ultimate_weapons';
                    $weaponsTableExists = true;
                    break;
                }
            }
            
            if (!$weaponsTableExists) {
                Log::warning('CS16 weapons table not found', [
                    'server_id' => $server->id,
                    'database' => $server->cs16_db_database,
                    'searched_table' => $tblWeapons
                ]);
                return [];
            }
            
            $tblStats = $server->cs16_tbl_stats ?: 'ultimate_stats';
            
            // First get the player's ID from the stats table
            $player = DB::connection($conn)->table($tblStats)
                ->where('steamid', $steamId2)
                ->first();
                
            if (!$player) {
                Log::warning('CS16 player not found in stats table', [
                    'server_id' => $server->id,
                    'steam_id' => $steamId2,
                    'table' => $tblStats
                ]);
                return [];
            }
            
            // Get weapons using player_id
            Log::info('CS16 retrieving weapon stats', [
                'server_id' => $server->id, 
                'table' => $tblWeapons,
                'player_id' => $player->id
            ]);
            
            $weapons = DB::connection($conn)->table($tblWeapons)
                ->where('player_id', $player->id)
                ->get()->all();
            
            Log::info('CS16 weapon stats found', [
                'server_id' => $server->id,
                'steam_id' => $steamId2,
                'count' => count($weapons)
            ]);
            
            return $weapons;
        } catch (\Throwable $e) {
            Log::error('CS16 getPlayerWeaponStats failed', [
                'server_id' => $server->id,
                'steam_id' => $steamId2,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Get player map stats
     */
    public function getPlayerMapStats(Server $server, string $steamId2): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        // Get the maps table name
        $tblMaps = $server->cs16_tbl_maps ?: 'ultimate_stats_maps';
        
        try {
            // Check if any map table exists
            $tables = DB::connection($conn)->select('SHOW TABLES');
            $tableField = 'Tables_in_' . $server->cs16_db_database;
            $mapsTableExists = false;
            
            foreach ($tables as $table) {
                if ($table->$tableField === $tblMaps) {
                    $mapsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_stats_maps' && $tblMaps !== 'ultimate_stats_maps') {
                    $tblMaps = 'ultimate_stats_maps';
                    $mapsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_maps' && $tblMaps !== 'ultimate_maps') {
                    $tblMaps = 'ultimate_maps';
                    $mapsTableExists = true;
                    break;
                }
            }
            
            // Skip if no maps table exists
            if (!$mapsTableExists) {
                Log::info('CS16 maps table does not exist', [
                    'server_id' => $server->id,
                    'searched_table' => $tblMaps
                ]);
                return [];
            }
            
            // Get the stats table name
            $tblStats = $server->cs16_tbl_stats ?: 'ultimate_stats';
            
            // First get the player's ID from the stats table
            $player = DB::connection($conn)->table($tblStats)
                ->where('steamid', $steamId2)
                ->first();
                
            if (!$player) return [];
            
            // Get table columns to determine which field to use
            $columns = DB::connection($conn)->select("SHOW COLUMNS FROM `$tblMaps`");
            $usePlayerId = false;
            
            foreach ($columns as $column) {
                if ($column->Field === 'player_id') {
                    $usePlayerId = true;
                    break;
                }
            }
            
            // Use appropriate column for query
            if ($usePlayerId) {
                return DB::connection($conn)->table($tblMaps)
                    ->where('player_id', $player->id)
                    ->get()->all();
            } else {
                return DB::connection($conn)->table($tblMaps)
                    ->where('steamid', $steamId2)
                    ->get()->all();
            }
        } catch (\Throwable $e) {
            Log::error('CS16 getPlayerMapStats failed', [
                'server_id' => $server->id,
                'steam_id' => $steamId2,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Get top players by kills
     */
    public function getTopPlayers(Server $server, int $limit = 10): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        $tblStats = $server->cs16_tbl_stats ?: 'ultimate_stats';
        
        try {
            $players = DB::connection($conn)->table($tblStats)
                ->orderByDesc('kills')
                ->limit($limit)
                ->get();
                
            $result = [];
            
            foreach ($players as $player) {
                $steam64 = SteamIdConverter::toSteam64($player->steamid ?? null);
                $user = $steam64 ? User::where('steam_id', $steam64)->first() : null;
                
                $result[] = [
                    'name' => $player->name,
                    'steamid' => $steam64,
                    'steamid2' => $player->steamid ?? null,
                    'kills' => $player->kills ?? 0,
                    'deaths' => $player->deaths ?? 0,
                    'kd' => $player->deaths > 0 ? round($player->kills / $player->deaths, 2) : $player->kills,
                    'headshots' => $player->hs_kills ?? 0,
                    'hs_percent' => $player->kills > 0 ? round(($player->hs_kills / $player->kills) * 100, 1) : 0,
                    'skill' => $player->skill ?? 0,
                    'score' => $player->skill ?? 0,
                    'playtime_seconds' => $player->time ?? 0,
                    'user' => $user
                ];
            }
            
            return $result;
        } catch (\Throwable $e) {
            Log::error('CS16 getTopPlayers failed', [
                'server_id' => $server->id,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Get server overall stats
     */
    public function getServerStats(Server $server): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        $tblStats = $server->cs16_tbl_stats ?: 'ultimate_stats';
        
        try {
            $totalPlayers = DB::connection($conn)->table($tblStats)->count();
            $totalKills = DB::connection($conn)->table($tblStats)->sum('kills');
            $totalDeaths = DB::connection($conn)->table($tblStats)->sum('deaths');
            $totalHeadshots = DB::connection($conn)->table($tblStats)->sum('hs_kills');
            $totalPlaytime = DB::connection($conn)->table($tblStats)->sum('time');
            
            return [
                'total_players' => $totalPlayers,
                'total_kills' => $totalKills,
                'total_deaths' => $totalDeaths,
                'total_headshots' => $totalHeadshots,
                'headshot_percent' => $totalKills > 0 ? round(($totalHeadshots / $totalKills) * 100, 1) : 0,
                'total_playtime' => $totalPlaytime,
                'total_playtime_hours' => round($totalPlaytime / 3600, 1)
            ];
        } catch (\Throwable $e) {
            Log::error('CS16 getServerStats failed', [
                'server_id' => $server->id,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Aggregate stats for a user across all CS1.6 servers
     */
    public function aggregateUserStats(string $steam64, $servers): array
    {
        if (!ctype_digit($steam64)) return [];
        
        $total = [
            'kills' => 0,
            'deaths' => 0,
            'headshots' => 0,
            'assists' => 0,
            'shots' => 0,
            'hits' => 0,
            'bombs_planted' => 0,
            'bombs_defused' => 0,
            'playtime_seconds' => 0,
            'rounds_tr' => 0,
            'rounds_ct' => 0,
            'skill' => 0,
            'score' => 0,
        ];
        
        $validServers = 0;
        
        foreach ($servers as $server) {
            if (!$server || $server->game_type !== 'cs16') continue;
            
            $stats = $this->getPlayerStats($server, $steam64);
            if (!$stats) continue;
            
            $validServers++;
            
            $total['kills'] += $stats['kills'] ?? 0;
            $total['deaths'] += $stats['deaths'] ?? 0;
            $total['headshots'] += $stats['headshots'] ?? 0;
            $total['assists'] += $stats['assists'] ?? 0;
            $total['shots'] += $stats['shots'] ?? 0;
            $total['hits'] += $stats['hits'] ?? 0;
            $total['bombs_planted'] += $stats['bombs_planted'] ?? 0;
            $total['bombs_defused'] += $stats['bombs_defused'] ?? 0;
            $total['playtime_seconds'] += $stats['playtime'] ?? 0;
            $total['rounds_tr'] += $stats['rounds_tr'] ?? 0;
            $total['rounds_ct'] += $stats['rounds_ct'] ?? 0;
            $total['skill'] += $stats['skill'] ?? 0;
            $total['score'] += $stats['score'] ?? 0;
            
            // Log successful stats found for debugging
            Log::info("Found CS16 stats", [
                'server_id' => $server->id,
                'user_steam_id' => $steam64,
                'stats' => json_encode($stats)
            ]);
        }
        
        // Calculate derived statistics
        $total['kd'] = $total['deaths'] > 0 ? round($total['kills'] / $total['deaths'], 2) : $total['kills'];
        $total['hs_percent'] = $total['kills'] > 0 ? round(($total['headshots'] / $total['kills']) * 100, 1) : 0;
        $total['accuracy'] = $total['shots'] > 0 ? round(($total['hits'] / $total['shots']) * 100, 1) : 0;
        $total['avg_skill'] = $validServers > 0 ? round($total['skill'] / $validServers, 0) : 0;
        
        return $total;
    }
    
    /**
     * Get the most used weapons across the server
     * 
     * @param Server $server The server to query
     * @param int $limit Number of top weapons to return
     * @return array Array of weapons with stats
     */
    public function getTopWeapons(Server $server, int $limit = 5): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        // Force the weapons table name to ultimate_stats_weapons which we know exists
        $tblWeapons = 'ultimate_stats_weapons';
        
        try {
            // Debug the connection and table
            Log::info('Fetching CS16 weapon stats', [
                'server_id' => $server->id, 
                'database' => $server->cs16_db_database,
                'table' => $tblWeapons
            ]);
            
            // Get column names from weapons table
            $columns = DB::connection($conn)->select("SHOW COLUMNS FROM `$tblWeapons`");
            $hasWeaponColumn = false;
            $weaponNameColumn = 'weapon';
            
            // Check if we have a weapon name column
            foreach ($columns as $column) {
                if ($column->Field === 'weapon' || $column->Field === 'name' || $column->Field === 'weapon_name') {
                    $hasWeaponColumn = true;
                    $weaponNameColumn = $column->Field;
                    break;
                }
            }
            
            if (!$hasWeaponColumn) {
                Log::warning('CS16 weapons table has no weapon name column', [
                    'server_id' => $server->id,
                    'table' => $tblWeapons
                ]);
                return [];
            }
            
            // We know the column structure from your database output:
            // - weapon: the weapon name (with weapon_ prefix)
            // - kills: number of kills with this weapon
            // - hs_kills: number of headshot kills
            
            // Group by weapon, sum the kills and headshots
            $weapons = DB::connection($conn)->table($tblWeapons)
                ->select(
                    'weapon',
                    DB::raw('SUM(kills) as total_kills'),
                    DB::raw('SUM(hs_kills) as total_headshots')
                )
                ->groupBy('weapon')
                ->orderByDesc('total_kills')
                ->limit($limit)
                ->get();
            
            $result = [];
            
            foreach ($weapons as $weapon) {
                // Since we're selecting the 'weapon' column directly, use that property name
                $weaponName = $weapon->weapon;
                $totalKills = $weapon->total_kills ?? 0;
                $totalHeadshots = $weapon->total_headshots ?? 0;
                
                // Map CS weapon codes to human-readable names and icons
                $weaponInfo = $this->mapWeaponNameAndIcon($weaponName);
                
                $result[] = [
                    'name' => $weaponInfo['name'],
                    'kills' => $totalKills,
                    'headshots' => $totalHeadshots,
                    'icon' => $weaponInfo['icon']
                ];
            }
            
            return $result;
            
        } catch (\Throwable $e) {
            Log::error('Failed to get CS16 top weapons', [
                'server_id' => $server->id,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Get the most played maps across the server
     * 
     * @param Server $server The server to query
     * @param int $limit Number of top maps to return
     * @return array Array of maps with stats
     */
    public function getTopMaps(Server $server, int $limit = 4): array
    {
        $conn = $this->prepareConnection($server);
        if (!$conn) return [];
        
        // Get the maps table name
        $tblMaps = $server->cs16_tbl_maps ?: 'ultimate_stats_maps';
        
        try {
            // Check if the table exists
            $tables = DB::connection($conn)->select('SHOW TABLES');
            $tableField = 'Tables_in_' . $server->cs16_db_database;
            $mapsTableExists = false;
            
            foreach ($tables as $table) {
                if ($table->$tableField === $tblMaps) {
                    $mapsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_stats_maps' && $tblMaps !== 'ultimate_stats_maps') {
                    $tblMaps = 'ultimate_stats_maps';
                    $mapsTableExists = true;
                    break;
                } elseif ($table->$tableField === 'ultimate_maps' && $tblMaps !== 'ultimate_maps') {
                    $tblMaps = 'ultimate_maps';
                    $mapsTableExists = true;
                    break;
                }
            }
            
            if (!$mapsTableExists) {
                Log::warning('CS16 maps table not found', [
                    'server_id' => $server->id,
                    'database' => $server->cs16_db_database,
                    'searched_table' => $tblMaps
                ]);
                return [];
            }
            
            // Get column names from maps table
            $columns = DB::connection($conn)->select("SHOW COLUMNS FROM `$tblMaps`");
            $hasMapColumn = false;
            $mapNameColumn = 'map';
            $roundsColumn = 'rounds';
            
            // Check if we have a map name column
            foreach ($columns as $column) {
                if ($column->Field === 'map' || $column->Field === 'name' || $column->Field === 'mapname') {
                    $hasMapColumn = true;
                    $mapNameColumn = $column->Field;
                }
                
                // Check if we have a rounds column
                if ($column->Field === 'rounds' || $column->Field === 'count') {
                    $roundsColumn = $column->Field;
                }
            }
            
            if (!$hasMapColumn) {
                Log::warning('CS16 maps table has no map name column', [
                    'server_id' => $server->id,
                    'table' => $tblMaps
                ]);
                return [];
            }
            
            // Group by map, sum the rounds
            $maps = DB::connection($conn)->table($tblMaps)
                ->select(
                    $mapNameColumn,
                    DB::raw("SUM($roundsColumn) as total_rounds")
                )
                ->groupBy($mapNameColumn)
                ->orderByDesc('total_rounds')
                ->limit($limit)
                ->get();
            
            $result = [];
            
            foreach ($maps as $map) {
                $mapName = $map->$mapNameColumn;
                $totalRounds = $map->total_rounds ?? 0;
                
                // Get a simplified map name for image
                $imageCode = $this->simplifyMapName($mapName);
                
                $result[] = [
                    'name' => $mapName,
                    'rounds' => $totalRounds,
                    'image' => $imageCode
                ];
            }
            
            return $result;
            
        } catch (\Throwable $e) {
            Log::error('Failed to get CS16 top maps', [
                'server_id' => $server->id,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
    
    /**
     * Map CS 1.6 weapon codes to human-readable names and icons
     */
    private function mapWeaponNameAndIcon(string $weaponCode): array
    {
        $map = [
            'ak47' => ['name' => 'AK-47', 'icon' => 'ak47'],
            'aug' => ['name' => 'AUG', 'icon' => 'aug'],
            'awp' => ['name' => 'AWP', 'icon' => 'awp'],
            'deagle' => ['name' => 'Desert Eagle', 'icon' => 'deagle'],
            'elite' => ['name' => 'Dual Berettas', 'icon' => 'elite'],
            'famas' => ['name' => 'FAMAS', 'icon' => 'famas'],
            'fiveseven' => ['name' => 'Five-Seven', 'icon' => 'fiveseven'],
            'g3sg1' => ['name' => 'G3SG1', 'icon' => 'g3sg1'],
            'galil' => ['name' => 'Galil', 'icon' => 'galil'],
            'glock' => ['name' => 'Glock', 'icon' => 'glock'],
            'glock18' => ['name' => 'Glock-18', 'icon' => 'glock'],
            'm249' => ['name' => 'M249', 'icon' => 'm249'],
            'm3' => ['name' => 'M3 Super 90', 'icon' => 'm3'],
            'm4a1' => ['name' => 'M4A1', 'icon' => 'm4a1'],
            'mac10' => ['name' => 'MAC-10', 'icon' => 'mac10'],
            'mp5' => ['name' => 'MP5', 'icon' => 'mp5'],
            'mp5navy' => ['name' => 'MP5 Navy', 'icon' => 'mp5'],
            'p228' => ['name' => 'P228', 'icon' => 'p228'],
            'p90' => ['name' => 'P90', 'icon' => 'p90'],
            'scout' => ['name' => 'Scout', 'icon' => 'scout'],
            'sg550' => ['name' => 'SG 550', 'icon' => 'sg550'],
            'sg552' => ['name' => 'SG 552', 'icon' => 'sg552'],
            'tmp' => ['name' => 'TMP', 'icon' => 'tmp'],
            'ump45' => ['name' => 'UMP-45', 'icon' => 'ump45'],
            'usp' => ['name' => 'USP', 'icon' => 'usp'],
            'xm1014' => ['name' => 'XM1014', 'icon' => 'xm1014'],
            'knife' => ['name' => 'Knife', 'icon' => 'knife'],
            'hegrenade' => ['name' => 'HE Grenade', 'icon' => 'hegrenade'],
            'flashbang' => ['name' => 'Flashbang', 'icon' => 'flashbang'],
            'smokegrenade' => ['name' => 'Smoke Grenade', 'icon' => 'smokegrenade'],
        ];
        
        // Log the original weapon code for debugging
        Log::info('Mapping weapon name', ['original' => $weaponCode]);
        
        // Clean up the weapon code - remove prefixes like weapon_
        $code = strtolower($weaponCode);
        $code = str_replace(['weapon_', 'knife_', 'grenade_'], '', $code);
        
        // Return the mapped name and icon or use the original code as fallback
        return $map[$code] ?? [
            'name' => ucfirst(str_replace('weapon_', '', $weaponCode)), 
            'icon' => 'generic'
        ];
    }
    
    /**
     * Simplify map name for image reference
     */
    private function simplifyMapName(string $mapName): string
    {
        // Remove prefixes like de_, cs_, etc.
        $simplified = preg_replace('/^(de|cs|as|he|ka|fy|awp|aim|am|gg|scoutzknivez|35hp)_/', '', strtolower($mapName));
        
        // Common CS map names
        $commonMaps = [
            'dust2' => 'dust2',
            'dust' => 'dust',
            'inferno' => 'inferno',
            'nuke' => 'nuke',
            'train' => 'train',
            'cbble' => 'cbble',
            'italy' => 'italy',
            'office' => 'office',
            'cache' => 'cache',
            'mirage' => 'mirage',
            'aztec' => 'aztec',
            'vertigo' => 'vertigo',
            'assault' => 'assault',
            'militia' => 'militia',
        ];
        
        return $commonMaps[$simplified] ?? 'generic';
    }
}