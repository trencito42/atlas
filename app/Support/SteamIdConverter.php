<?php

namespace App\Support;

class SteamIdConverter
{
    // Base constant used to convert account IDs to SteamID64
    public const STEAMID64_BASE = 76561197960265728;

    /**
     * Convert a variety of Steam ID formats to SteamID64 (as string).
     * Supports:
     * - SteamID64 (numeric, length >= 16)
     * - SteamID2: STEAM_1:X:Y or STEAM_0:X:Y
     * - SteamID3: [U:1:ACCOUNT_ID]
     * Returns null if not recognized.
     */
    public static function toSteam64(?string $id): ?string
    {
        if (! $id) {
            return null;
        }
        $id = trim($id);

        // Numeric already
        if (ctype_digit($id) && strlen($id) >= 16) {
            return $id;
        }

        // SteamID3: [U:1:ACCOUNT_ID]
        if (preg_match('/^\[U:(\d+):(\d+)\]$/', $id, $m)) {
            $universe = (int) $m[1]; // usually 1
            $accountId = (int) $m[2];

            return (string) (self::STEAMID64_BASE + $accountId);
        }

        // SteamID2: STEAM_X:Y:Z  (X often 0 or 1)
        if (preg_match('/^STEAM_([0-5]):([0-1]):(\d+)$/', $id, $m)) {
            $universe = (int) $m[1]; // 0 or 1 typically
            $Y = (int) $m[2];
            $Z = (int) $m[3];
            $accountId = $Z * 2 + $Y;

            return (string) (self::STEAMID64_BASE + $accountId);
        }

        return null;
    }

    /**
     * Convert SteamID64 to Steam2 format (STEAM_0:Y:Z)
     * For UltimateStats compatibility
     */
    public static function toSteam2(string $steam64): ?string
    {
        if (! ctype_digit($steam64)) {
            return null;
        }

        $steamId64 = (int) $steam64;
        $accountId = $steamId64 - self::STEAMID64_BASE;

        if ($accountId < 1) {
            return null;
        }

        $y = $accountId % 2;
        $z = ($accountId - $y) / 2;

        return "STEAM_0:{$y}:{$z}";
    }

    /**
     * Convert SteamID64 to Steam3 format [U:1:ACCOUNT_ID]
     */
    public static function toSteam3(string $steam64): ?string
    {
        if (! ctype_digit($steam64)) {
            return null;
        }

        $steamId64 = (int) $steam64;
        $accountId = $steamId64 - self::STEAMID64_BASE;

        if ($accountId < 1) {
            return null;
        }

        return "[U:1:{$accountId}]";
    }

    /**
     * Get all formats from a valid Steam ID
     * Returns an array with keys 'steam2', 'steam3', 'steam64'
     * Returns null if the input is invalid
     */
    public static function getAllFormats(string $anyFormat): ?array
    {
        $steam64 = self::toSteam64($anyFormat);
        if (! $steam64) {
            return null;
        }

        return [
            'steam2' => self::toSteam2($steam64),
            'steam3' => self::toSteam3($steam64),
            'steam64' => $steam64,
        ];
    }
}
