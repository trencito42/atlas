<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Services\ServerQuery\QueryManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ServerPlayersController extends Controller
{
    public function index(Request $request)
    {
        $maxPlayersPerServer = $request->get('max_players', 6);
        $maxServers = $request->get('max_servers', 0);
        
        // Cache for longer (10 minutes) since this is async loaded
        $cacheKey = 'api_server_players_' . md5(serialize([$maxPlayersPerServer, $maxServers]));
        
        $data = Cache::remember($cacheKey, 600, function() use ($maxPlayersPerServer, $maxServers) {
            // Get servers
            $serversQuery = Server::query();
            $servers = $maxServers > 0 
                ? $serversQuery->take($maxServers)->get(['id', 'name', 'game_type', 'ip', 'port'])
                : $serversQuery->get(['id', 'name', 'game_type', 'ip', 'port']);
            
            $queryManager = new QueryManager();
            $serverData = [];
            $totalPlayers = 0;
            
            foreach ($servers as $server) {
                try {
                    // Set a strict timeout for server queries (5 seconds max per server)
                    $originalTimeLimit = ini_get('max_execution_time');
                    set_time_limit(5);
                    
                    $serverQueryData = $queryManager->query($server);
                    
                    if ($serverQueryData['is_online'] && !empty($serverQueryData['players_list'])) {
                        $playersList = [];
                        $playerCount = 0;
                        
                        foreach ((array)$serverQueryData['players_list'] as $player) {
                            if ($playerCount >= $maxPlayersPerServer) break;
                            
                            $playerName = is_array($player) ? ($player['name'] ?? '') : trim((string)$player);
                            if (empty($playerName)) continue;
                            
                            // Simplified user lookup without complex matching
                            $user = null;
                            try {
                                $user = \App\Models\User::select('id', 'name', 'avatar')
                                    ->where('name', $playerName)
                                    ->orWhere('steam_username', $playerName)
                                    ->orWhere('minecraft_username', $playerName)
                                    ->first();
                            } catch (\Exception $e) {
                                // Skip user lookup on error
                            }
                            
                            $playersList[] = [
                                'player_name' => $playerName,
                                'user' => $user ? [
                                    'id' => $user->id,
                                    'name' => $user->name,
                                    'avatar_url' => $user->avatar_url ?? '/images/default-avatar.png',
                                ] : null
                            ];
                            $playerCount++;
                        }
                        
                        if (!empty($playersList)) {
                            $serverData[] = [
                                'id' => $server->id,
                                'name' => $server->name,
                                'game_type' => $server->game_type,
                                'player_count' => count($playersList),
                                'max_players' => $serverQueryData['max_players'] ?? 0,
                                'players' => $playersList
                            ];
                            $totalPlayers += count($playersList);
                        }
                    } else {
                        // Server offline or no players
                        $serverData[] = [
                            'id' => $server->id,
                            'name' => $server->name,
                            'game_type' => $server->game_type,
                            'player_count' => 0,
                            'max_players' => 0,
                            'players' => [],
                            'offline' => true
                        ];
                    }
                } catch (\Exception $e) {
                    // Server query failed
                    $serverData[] = [
                        'id' => $server->id,
                        'name' => $server->name,
                        'game_type' => $server->game_type,
                        'player_count' => 0,
                        'max_players' => 0,
                        'players' => [],
                        'error' => true
                    ];
                } finally {
                    // Restore original time limit
                    if (isset($originalTimeLimit)) {
                        set_time_limit($originalTimeLimit ?: 0);
                    }
                }
            }
            
            return [
                'servers' => $serverData,
                'total_players' => $totalPlayers,
                'last_updated' => now()->toIso8601String()
            ];
        });
        
        return response()->json($data);
    }
}