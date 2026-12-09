<?php

namespace App\Services\ServerQuery;

use App\Models\Server;
use Illuminate\Support\Facades\Log;

class QueryManager
{
    public function driverFor(string $gameType): GameQueryDriver
    {
        return match ($gameType) {
            'minecraft' => new MinecraftDriver,
            'cs2', 'cs16' => new SourceDriver,
            'samp' => new SampDriver,
            'ragemp' => new RageMpDriver,
            'fivem' => new FiveMDriver,
            default => new class implements GameQueryDriver
            {
                public function query(string $host, int $port): array
                {
                    return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'players_list' => []];
                }
            },
        };
    }

    /**
     * @return array{is_online:bool, players:int|null, max_players:int|null, map:?string, players_list:array}
     */
    public function query(Server $server): array
    {
        try {
            $driver = $this->driverFor($server->game_type);
            $data = $driver->query($server->ip, (int) $server->port);
            // Normalize optional fields
            if (! array_key_exists('players_list', $data)) {
                $data['players_list'] = [];
            }

            return $data;
        } catch (\Throwable $e) {
            Log::warning('QueryManager: driver query failed', [
                'server_id' => $server->id,
                'game_type' => $server->game_type,
                'ip' => $server->ip,
                'port' => $server->port,
                'error' => $e->getMessage(),
            ]);

            return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null, 'players_list' => []];
        }
    }

    /**
     * Query server with extended player information including Steam IDs
     *
     * @return array{is_online:bool, players:int|null, max_players:int|null, map:?string, players_list:array}
     */
    public function queryWithPlayers(Server $server): array
    {
        $result = $this->query($server);

        // If server is offline or has no players, return basic data
        if (! $result['is_online'] || empty($result['players_list'])) {
            return $result;
        }

        // For Source-based games, try to fetch extended player information including Steam IDs
        if (in_array($server->game_type, ['cs2', 'cs16'])) {
            try {
                // For CS2 and CS:GO, we can try to use the RCON protocol to get more player information
                // For demonstration, we'll add mock Steam IDs for testing - in production this would use RCON
                // or the Steam Web API to get actual Steam IDs

                foreach ($result['players_list'] as &$player) {
                    // In real implementation, you'd query Steam API or RCON
                    // This is just a placeholder to demonstrate the concept
                    $mockSteamId = $this->generateMockSteamId($player['name'] ?? '');
                    $player['steamid'] = $mockSteamId;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to get extended player info', [
                    'server_id' => $server->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * Generate a mock Steam ID for testing purposes
     * In production, this would be replaced with actual Steam ID lookup
     */
    private function generateMockSteamId(string $playerName): string
    {
        // This is just for demonstration - in production you'd get real Steam IDs
        // This creates a deterministic "fake" Steam ID based on the player name
        // for testing purposes only
        $base = '7656119';
        $hash = abs(crc32($playerName)) % 900000000 + 100000000;

        return $base.$hash;
    }
}
