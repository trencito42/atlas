<?php

namespace App\Services\ServerQuery;

use GuzzleHttp\Client;

class FiveMDriver implements GameQueryDriver
{
    public function query(string $host, int $port): array
    {
        $client = new Client(['timeout' => 3.0, 'http_errors' => false]);
        try {
            $playersResp = $client->get("http://{$host}:{$port}/players.json");
            $infoResp = $client->get("http://{$host}:{$port}/info.json");
            $players = json_decode((string) $playersResp->getBody(), true) ?: [];
            $info = json_decode((string) $infoResp->getBody(), true) ?: [];

            return [
                'is_online' => $playersResp->getStatusCode() === 200,
                'players' => is_array($players) ? count($players) : null,
                'max_players' => isset($info['vars']['sv_maxClients']) ? (int) $info['vars']['sv_maxClients'] : null,
                'map' => $info['mapname'] ?? null,
            ];
        } catch (\Throwable $e) {
            return ['is_online' => false, 'players' => null, 'max_players' => null, 'map' => null];
        }
    }
}
