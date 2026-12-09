<?php

return [
    /*
    | Signed release feed. An https:// URL (the vendor's update server) or a local
    | file path (offline/manual updates). Empty = no automatic update checks.
    */
    'feed_url' => env('UPDATES_FEED_URL'),

    /*
    | Default automatic-update policy; admins change it in Admin → System → Updates
    | (stored in the database). none | security | patch
    | "patch" applies security and patch releases. Minor and major releases are
    | never applied automatically.
    */
    'auto_apply' => env('UPDATES_AUTO_APPLY', 'none'),

    /*
    | Where downloads, staging folders and backups are kept.
    */
    'work_path' => storage_path('app/updates'),

    /*
    | mysqldump binary for the pre-update database backup. When it is not found,
    | the update asks the admin to confirm they have their own database backup.
    */
    'mysqldump' => env('UPDATES_MYSQLDUMP', 'mysqldump'),

    /*
    | Paths an update package may never write to (customer data and configuration).
    */
    'protected_paths' => [
        '.env', 'storage/', 'bootstrap/cache/', 'public/storage', 'themes/', '.git/',
    ],
];
