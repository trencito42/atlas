<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Plan Player Analytics (Minecraft) adapter
    |--------------------------------------------------------------------------
    |
    | Optional read-only connection to a Plan analytics database. Disabled by
    | default; every connection value must be supplied by the installation.
    |
    */

    'connection' => [
        'host' => env('PLAN_DB_HOST'),
        'port' => env('PLAN_DB_PORT', 3306),
        'database' => env('PLAN_DB_DATABASE'),
        'username' => env('PLAN_DB_USERNAME'),
        'password' => env('PLAN_DB_PASSWORD'),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],

    'cache_duration' => 300,
    'enabled' => (bool) env('PLAN_ENABLED', false),
];
