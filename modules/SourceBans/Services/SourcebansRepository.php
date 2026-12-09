<?php

namespace Modules\SourceBans\Services;

use App\Models\Server;
use App\Support\SteamIdConverter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SourcebansRepository
{
    public function isConfigured(): bool
    {
        return (bool) (config('sourcebans.enabled') && config('database.connections.sourcebans.database'));
    }

    public function isConfiguredForServer(Server $server): bool
    {
        return (bool) ($server->sb_db_host && $server->sb_db_database && $server->sb_db_username);
    }

    protected function connectionNameForServer(Server $server): string
    {
        return 'sourcebans_srv_'.$server->id;
    }

    protected function prepareConnectionForServer(Server $server): string
    {
        $name = $this->connectionNameForServer($server);
        config([
            'database.connections.'.$name => [
                'driver' => 'mysql',
                'host' => $server->sb_db_host,
                'port' => $server->sb_db_port ?: 3306,
                'database' => $server->sb_db_database,
                'username' => $server->sb_db_username,
                'password' => $server->sb_db_password,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => $server->sb_db_prefix ?: 'sb_',
                'prefix_indexes' => true,
                'strict' => false,
            ],
        ]);

        return $name;
    }

    public function activeBansForSteam64(string $steam64): array
    {
        if (! $this->isConfigured()) {
            return [];
        }
        $authids = $this->possibleAuthIds($steam64);

        try {
            $prefix = config('database.connections.sourcebans.prefix', 'sb_');
            $table = $prefix.'bans';
            $rows = DB::connection('sourcebans')->table($table)
                ->whereIn('authid', $authids)
                ->where('RemoveType', 0)
                ->where(function ($q) {
                    $q->where('ends', 0)->orWhere('ends', '>', time());
                })
                ->orderByDesc('created')
                ->limit(10)
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans activeBansForSteam64 failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function activeBansForSteam64AcrossAllServers(string $steam64): array
    {
        $results = [];
        $servers = Server::whereNotNull('sb_db_host')->get();
        foreach ($servers as $server) {
            if (! $this->isConfiguredForServer($server)) {
                continue;
            }
            $connection = $this->prepareConnectionForServer($server);
            $authids = $this->possibleAuthIds($steam64);
            try {
                $prefix = config('database.connections.'.$connection.'.prefix', 'sb_');
                $table = $prefix.'bans';
                $rows = DB::connection($connection)->table($table)
                    ->whereIn('authid', $authids)
                    ->where('RemoveType', 0)
                    ->where(function ($q) {
                        $q->where('ends', 0)->orWhere('ends', '>', time());
                    })
                    ->orderByDesc('created')
                    ->limit(10)
                    ->get();
                foreach ($rows as $r) {
                    $results[] = (array) $r;
                }
            } catch (\Throwable $e) {
                Log::warning('SB across servers check failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);
            }
        }

        return $results;
    }

    public function banHistoryForSteam64(string $steam64, int $limit = 50): array
    {
        if (! $this->isConfigured()) {
            return [];
        }
        $authids = $this->possibleAuthIds($steam64);
        try {
            $prefix = config('database.connections.sourcebans.prefix', 'sb_');
            $table = $prefix.'bans';
            $rows = DB::connection('sourcebans')->table($table)
                ->whereIn('authid', $authids)
                ->orderByDesc('created')
                ->limit($limit)
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans banHistoryForSteam64 failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function bansForServerSid(?int $sid, int $limit = 50): array
    {
        if (! $this->isConfigured() || ! $sid) {
            return [];
        }
        try {
            $prefix = config('database.connections.sourcebans.prefix', 'sb_');
            $table = $prefix.'bans';
            $rows = DB::connection('sourcebans')->table($table)
                ->where('sid', $sid)
                ->where('RemoveType', 0)
                ->orderByDesc('created')
                ->limit($limit)
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans bansForServerSid failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function bansForServerSidOnServer(Server $server, int $sid, int $limit = 50): array
    {
        if (! $this->isConfiguredForServer($server) || ! $sid) {
            return [];
        }
        try {
            $connection = $this->prepareConnectionForServer($server);
            $prefix = config('database.connections.'.$connection.'.prefix', 'sb_');
            $table = $prefix.'bans';
            $rows = DB::connection($connection)->table($table)
                ->where('sid', $sid)
                ->where('RemoveType', 0)
                ->orderByDesc('created')
                ->limit($limit)
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans bansForServerSidOnServer failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    public function admins(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }
        try {
            $prefix = config('database.connections.sourcebans.prefix', 'sb_');
            $table = $prefix.'admins';
            $rows = DB::connection('sourcebans')->table($table)
                ->orderBy('user', 'asc')
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans admins failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    public function adminsOnServer(Server $server): array
    {
        if (! $this->isConfiguredForServer($server)) {
            return [];
        }
        try {
            $connection = $this->prepareConnectionForServer($server);
            $prefix = config('database.connections.'.$connection.'.prefix', 'sb_');
            $table = $prefix.'admins';
            $rows = DB::connection($connection)->table($table)
                ->orderBy('user', 'asc')
                ->get();

            return $rows->map(function ($r) {
                return (array) $r;
            })->all();
        } catch (\Throwable $e) {
            Log::warning('SourceBans adminsOnServer failed', ['server_id' => $server->id, 'error' => $e->getMessage()]);

            return [];
        }
    }

    public function possibleAuthIds(string $steam64): array
    {
        // SB++ commonly stores STEAM_1:X:Y or [U:1:ACCOUNTID]
        if (! ctype_digit($steam64)) {
            return [];
        }
        $s64 = (int) $steam64;
        $accountId = $s64 - SteamIdConverter::STEAMID64_BASE;
        $Y = $accountId % 2;
        $Z = intdiv($accountId - $Y, 2);
        $steam2 = sprintf('STEAM_1:%d:%d', $Y, $Z);
        $steam2_0 = sprintf('STEAM_0:%d:%d', $Y, $Z);
        $steam3 = sprintf('[U:1:%d]', $accountId);

        return [$steam2, $steam2_0, $steam3, $steam64];
    }
}
