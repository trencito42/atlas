<?php

return [
    'enabled' => env('SOURCEBANS_ENABLED', false),

    // Database settings for SourceBans++ web database
    'database' => [
        'driver' => 'mysql',
        'host' => env('SOURCEBANS_DB_HOST', '127.0.0.1'),
        'port' => env('SOURCEBANS_DB_PORT', 3306),
        'database' => env('SOURCEBANS_DB_DATABASE', ''),
        'username' => env('SOURCEBANS_DB_USERNAME', ''),
        'password' => env('SOURCEBANS_DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => env('SOURCEBANS_DB_PREFIX', ''), // e.g., 'sb_'
        'strict' => true,
    ],

    // Optional API (if you enabled SB++ web API plugin)
    'api' => [
        'base_url' => env('SOURCEBANS_API_BASE_URL', ''),
        'key' => env('SOURCEBANS_API_KEY', ''),
        'timeout' => env('SOURCEBANS_API_TIMEOUT', 5),
    ],
];

