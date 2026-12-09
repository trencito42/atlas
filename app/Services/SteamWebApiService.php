<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SteamWebApiService
{
    protected ?string $key;

    public function __construct()
    {
        // Prefer an explicit steam_web.api_key, then the steam.client_secret (used for Socialite),
        // then old env keys. Keep nullable to avoid TypeError when not configured.
        $this->key = config('services.steam_web.api_key')
            ?? config('services.steam.client_secret')
            ?? env('STEAM_CLIENT_SECRET')
            ?? env('STEAM_WEB_API_KEY');
    }

    /**
     * Expose the configured key for quick runtime checks (useful in tinker/testing).
     */
    public function configuredKey(): ?string
    {
        return $this->key;
    }

    protected function enabled(): bool
    {
        return ! empty($this->key);
    }

    public function getProfileSummary(string $steamId): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember("steam:summary:$steamId", 600, function () use ($steamId) {
            $res = Http::retry(2, 200)->get('https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v2/', [
                'key' => $this->key,
                'steamids' => $steamId,
            ]);
            $players = $res->json('response.players') ?? [];

            return $players[0] ?? [];
        });
    }

    public function getRecentlyPlayed(string $steamId, int $count = 3): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember("steam:recent:$steamId:$count", 600, function () use ($steamId, $count) {
            $res = Http::retry(2, 200)->get('https://api.steampowered.com/IPlayerService/GetRecentlyPlayedGames/v1/', [
                'key' => $this->key,
                'steamid' => $steamId,
                'count' => $count,
            ]);

            return $res->json('response.games') ?? [];
        });
    }

    public function getBadges(string $steamId): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember("steam:badges:$steamId", 600, function () use ($steamId) {
            $res = Http::retry(2, 200)->get('https://api.steampowered.com/IPlayerService/GetBadges/v1/', [
                'key' => $this->key,
                'steamid' => $steamId,
            ]);

            return $res->json('response') ?? [];
        });
    }

    public function getOwnedGamesSummary(string $steamId): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember("steam:owned:$steamId:summary", 900, function () use ($steamId) {
            $res = Http::retry(2, 200)->get('https://api.steampowered.com/IPlayerService/GetOwnedGames/v1/', [
                'key' => $this->key,
                'steamid' => $steamId,
                'include_appinfo' => false,
            ]);
            $totalPlaytimeMins = 0;
            $games = $res->json('response.games') ?? [];
            foreach ($games as $g) {
                $totalPlaytimeMins += (int) ($g['playtime_forever'] ?? 0);
            }

            return [
                'game_count' => (int) ($res->json('response.game_count') ?? 0),
                'total_playtime_minutes' => $totalPlaytimeMins,
            ];
        });
    }

    public function getLevelAndXP(string $steamId): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return Cache::remember("steam:level:$steamId", 600, function () use ($steamId) {
            $levelRes = Http::retry(2, 200)->get('https://api.steampowered.com/IPlayerService/GetSteamLevel/v1/', [
                'key' => $this->key,
                'steamid' => $steamId,
            ]);
            $level = (int) ($levelRes->json('response.player_level') ?? 0);

            $xpRes = Http::retry(2, 200)->get('https://api.steampowered.com/IPlayerService/GetBadges/v1/', [
                'key' => $this->key,
                'steamid' => $steamId,
            ]);
            $playerXp = (int) ($xpRes->json('response.player_xp') ?? 0);
            $nextLevelXp = (int) ($xpRes->json('response.player_xp_needed_to_level_up') ?? 0);
            $currentLevelBaseXp = (int) ($xpRes->json('response.player_xp_needed_current_level') ?? 0);

            return [
                'level' => $level,
                'player_xp' => $playerXp,
                'xp_to_next' => $nextLevelXp,
                'xp_in_level' => $currentLevelBaseXp,
            ];
        });
    }
}
