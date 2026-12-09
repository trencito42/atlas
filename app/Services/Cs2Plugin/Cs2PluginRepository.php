<?php

namespace App\Services\Cs2Plugin;

use App\Models\Server;
use App\Models\User;
use App\Support\SteamIdConverter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Cs2PluginRepository
{
    /**
     * Determine if server has CS2 plugin DB configured.
     */
    public function isConfigured(Server $server): bool
    {
        return $server->game_type === 'cs2'
            && filled($server->cs2_db_host)
            && filled($server->cs2_db_database)
            && filled($server->cs2_db_username)
            && filled($server->cs2_db_password);
    }

    /**
     * Get a dynamic connection name for the given server.
     */
    protected function connectionName(Server $server): string
    {
        return 'cs2_plugin_'.$server->id;
    }

    /**
     * Ensure a dynamic DB connection exists for this server.
     * Returns the connection name or null on failure.
     */
    public function prepareConnection(Server $server): ?string
    {
        if (! $this->isConfigured($server)) {
            return null;
        }

        $name = $this->connectionName($server);

        // Build runtime database connection config
        config([
            'database.connections.'.$name => [
                'driver' => 'mysql',
                'host' => $server->cs2_db_host,
                'port' => $server->cs2_db_port ?: 3306,
                'database' => $server->cs2_db_database,
                'username' => $server->cs2_db_username,
                'password' => $server->cs2_db_password,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'strict' => true,
                'engine' => null,
                'options' => extension_loaded('pdo_mysql') ? array_filter([
                    \PDO::ATTR_TIMEOUT => 2,
                ]) : [],
            ],
        ]);

        // Reset any prior connection state
        DB::purge($name);

        // Quick smoke test
        try {
            DB::connection($name)->getPdo();

            return $name;
        } catch (\Throwable $e) {
            Log::warning('CS2 plugin DB connection failed', [
                'server_id' => $server->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Fetch top players from plugin DB.
     * Expects a table with columns: steam_id, name, kills, deaths, playtime_seconds.
     */
    public function getTopPlayers(Server $server, int $limit = 10): array
    {
        $name = $this->prepareConnection($server);
        if (! $name) {
            return [];
        }

        $tbl = $server->cs2_tbl_players ?: 'cs2_players';

        try {
            $rows = DB::connection($name)->table($tbl)
                ->select(['steam_id', 'name', 'kills', 'deaths', 'playtime_seconds'])
                ->orderByDesc('kills')
                ->limit($limit)
                ->get();

            // Match forum users by SteamID64
            $mapped = [];
            $steam64s = [];
            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                if ($s64) {
                    $steam64s[] = $s64;
                }
            }
            $users = User::whereIn('steam_id', array_unique($steam64s))->get()->keyBy('steam_id');

            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                $user = $s64 ? ($users[$s64] ?? null) : null;
                $kills = (int) ($r->kills ?? 0);
                $deaths = max((int) ($r->deaths ?? 0), 1);
                $kd = round($kills / $deaths, 2);
                $playtime = (int) ($r->playtime_seconds ?? 0);
                $mapped[] = [
                    'steam_id' => $r->steam_id,
                    'steam_id64' => $s64,
                    'name' => $r->name,
                    'kills' => $kills,
                    'deaths' => (int) ($r->deaths ?? 0),
                    'kd' => $kd,
                    'playtime_seconds' => $playtime,
                    'user' => $user,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            Log::warning('CS2 getTopPlayers failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Fetch active bans. Expected columns: steam_id, reason, expires_at (nullable), created_at, admin_name.
     */
    public function getBanList(Server $server, int $limit = 50): array
    {
        $name = $this->prepareConnection($server);
        if (! $name) {
            return [];
        }

        $tbl = $server->cs2_tbl_bans ?: 'cs2_bans';

        try {
            $q = DB::connection($name)->table($tbl)
                ->select(['steam_id', 'reason', 'expires_at', 'created_at', 'admin_name'])
                ->orderByDesc('created_at')
                ->limit($limit);

            $rows = $q->get();

            $mapped = [];
            $steam64s = [];
            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                if ($s64) {
                    $steam64s[] = $s64;
                }
            }
            $users = User::whereIn('steam_id', array_unique($steam64s))->get()->keyBy('steam_id');

            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                $user = $s64 ? ($users[$s64] ?? null) : null;
                $mapped[] = [
                    'steam_id' => $r->steam_id,
                    'steam_id64' => $s64,
                    'reason' => $r->reason,
                    'expires_at' => $r->expires_at ? (string) $r->expires_at : null,
                    'created_at' => $r->created_at ? (string) $r->created_at : null,
                    'admin_name' => $r->admin_name ?? null,
                    'user' => $user,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            Log::warning('CS2 getBanList failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Fetch staff list. Expected columns: steam_id, name, role
     */
    public function getStaff(Server $server): array
    {
        $name = $this->prepareConnection($server);
        if (! $name) {
            return [];
        }

        $tbl = $server->cs2_tbl_admins ?: 'cs2_admins';

        try {
            $rows = DB::connection($name)->table($tbl)
                ->select(['steam_id', 'name', 'role'])
                ->orderBy('role')
                ->orderBy('name')
                ->get();

            $steam64s = [];
            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                if ($s64) {
                    $steam64s[] = $s64;
                }
            }
            $users = User::whereIn('steam_id', array_unique($steam64s))->get()->keyBy('steam_id');

            $mapped = [];
            foreach ($rows as $r) {
                $s64 = SteamIdConverter::toSteam64($r->steam_id ?? '');
                $user = $s64 ? ($users[$s64] ?? null) : null;
                $mapped[] = [
                    'steam_id' => $r->steam_id,
                    'steam_id64' => $s64,
                    'name' => $r->name,
                    'role' => $r->role,
                    'user' => $user,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            Log::warning('CS2 getStaff failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Aggregate stats for a Steam64 across provided CS2 servers.
     */
    public function aggregateUserStats(string $steam64, $servers): array
    {
        if (! ctype_digit($steam64)) {
            return [];
        }
        $total = ['kills' => 0, 'deaths' => 0, 'playtime_seconds' => 0];
        foreach ($servers as $server) {
            if (! $server || $server->game_type !== 'cs2') {
                continue;
            }
            $conn = $this->prepareConnection($server);
            if (! $conn) {
                continue;
            }
            $tbl = $server->cs2_tbl_players ?: 'cs2_players';
            try {
                $row = DB::connection($conn)->table($tbl)
                    ->select(['steam_id', 'kills', 'deaths', 'playtime_seconds'])
                    ->where('steam_id', $steam64)
                    ->orWhere('steam_id', \App\Support\SteamIdConverter::toSteam2($steam64))
                    ->orWhere('steam_id', \App\Support\SteamIdConverter::toSteam3($steam64))
                    ->orderByDesc('kills')
                    ->first();
                if ($row) {
                    $total['kills'] += (int) ($row->kills ?? 0);
                    $total['deaths'] += (int) ($row->deaths ?? 0);
                    $total['playtime_seconds'] += (int) ($row->playtime_seconds ?? 0);
                }
            } catch (\Throwable $e) {
                Log::warning('CS2 aggregateUserStats failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);
            }
        }
        $d = max($total['deaths'], 1);
        $total['kd'] = round($total['kills'] / $d, 2);

        return $total;
    }
}
