<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class SourcebansServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register dynamic DB connection for SourceBans++ if enabled
        $cfg = config('sourcebans');
        if (!($cfg['enabled'] ?? false)) {
            return;
        }

        $db = $cfg['database'] ?? [];
        $prefix = (string)($db['prefix'] ?? '');
        Config::set('database.connections.sourcebans', [
            'driver' => $db['driver'] ?? 'mysql',
            'host' => $db['host'] ?? '127.0.0.1',
            'port' => $db['port'] ?? 3306,
            'database' => $db['database'] ?? '',
            'username' => $db['username'] ?? '',
            'password' => $db['password'] ?? '',
            'charset' => $db['charset'] ?? 'utf8mb4',
            'collation' => $db['collation'] ?? 'utf8mb4_unicode_ci',
            'prefix' => $prefix,
            'strict' => $db['strict'] ?? true,
        ]);
    }

    public function boot(): void
    {
        //
    }
}

