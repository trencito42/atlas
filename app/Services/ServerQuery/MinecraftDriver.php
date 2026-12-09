<?php

namespace App\Services\ServerQuery;

use xPaw\MinecraftQuery;
use xPaw\MinecraftQueryException;
use Illuminate\Support\Facades\Log;

class MinecraftDriver implements GameQueryDriver
{
    public function query(string $host, int $port): array
    {
        // First try the GameQ method
        $result = $this->queryWithMinecraftQuery($host, $port);
        
        // If that fails, try the basic ping method
        if (!$result['is_online']) {
            $result = $this->queryWithServerPing($host, $port);
        }
        
        return $result;
    }
    
    private function queryWithMinecraftQuery(string $host, int $port): array
    {
        $query = new MinecraftQuery();
        try {
            // Measure ping time
            $startTime = microtime(true);
            
            // Try different connection methods for different server types
            $query->Connect($host, $port, 3.0);
            
            // Try to get basic info first
            $info = $query->GetInfo();
            
            // Calculate ping in milliseconds
            $endTime = microtime(true);
            $ping = round(($endTime - $startTime) * 1000);
            
            if (!$info) {
                return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'players_list' => []];
            }
            
            // Try to get players list
            $playersList = [];
            try {
                $players = $query->GetPlayers();
                if (is_array($players)) {
                    foreach ($players as $player) {
                        if (is_string($player)) {
                            $playersList[] = ['name' => $player];
                        } elseif (is_array($player) && isset($player['name'])) {
                            $playersList[] = $player;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Players list might not be available, continue without it
                Log::debug('Could not get Minecraft players list', ['error' => $e->getMessage()]);
            }
            
            $result = [
                'is_online' => true,
                'players' => isset($info['Players']) ? (int)$info['Players'] : null,
                'max_players' => isset($info['MaxPlayers']) ? (int)$info['MaxPlayers'] : null,
                'map' => $info['Map'] ?? $info['Levelname'] ?? null,
                'ping' => $ping,
                'players_list' => $playersList,
            ];
            
            Log::info('Minecraft server query successful', [
                'host' => $host,
                'port' => $port,
                'result' => $result
            ]);
            
            return $result;
            
        } catch (MinecraftQueryException $e) {
            Log::warning('Minecraft query exception', [
                'host' => $host,
                'port' => $port,
                'error' => $e->getMessage()
            ]);
            return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'players_list' => []];
        } catch (\Throwable $e) {
            Log::warning('Minecraft query general error', [
                'host' => $host,
                'port' => $port,
                'error' => $e->getMessage()
            ]);
            return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'players_list' => []];
        } finally {
            try {
                $query->Close();
            } catch (\Throwable $e) {
                // Ignore cleanup errors
            }
        }
    }
    
    private function queryWithServerPing(string $host, int $port): array
    {
        try {
            // Measure ping time for simple connection
            $startTime = microtime(true);
            
            // Simple TCP connection test to see if server is responsive
            $socket = @fsockopen($host, $port, $errno, $errstr, 3);
            
            $endTime = microtime(true);
            $ping = round(($endTime - $startTime) * 1000);
            
            if (!$socket) {
                return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'players_list' => []];
            }
            
            fclose($socket);
            
            Log::info('Minecraft server ping successful (basic)', [
                'host' => $host,
                'port' => $port,
                'ping' => $ping
            ]);
            
            // Server is online but we can't get detailed info
            return [
                'is_online' => true,
                'players' => null,
                'max_players' => null,
                'map' => null,
                'ping' => $ping,
                'players_list' => [],
            ];
            
        } catch (\Throwable $e) {
            Log::warning('Minecraft ping failed', [
                'host' => $host,
                'port' => $port,
                'error' => $e->getMessage()
            ]);
            return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'ping' => null, 'players_list' => []];
        }
    }
}
