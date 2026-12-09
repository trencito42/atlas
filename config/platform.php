<?php

return [
    /*
    | Folder that holds module packages (<folder>/<Name>/module.json).
    */
    'modules_path' => env('PLATFORM_MODULES_PATH', base_path('modules')),

    /*
    | Compiled list of module states, read on every request instead of the
    | database. Tests point this at storage/framework/testing so they never
    | touch the development cache.
    */
    'modules_cache' => env('PLATFORM_MODULES_CACHE', base_path('bootstrap/cache/modules.php')),

    /*
    | Written by the installer. While it is missing (and the database has no
    | administrator) every request is sent to the /install wizard.
    */
    'installed_lock' => env('PLATFORM_INSTALLED_LOCK', storage_path('app/installed.lock')),

    /*
    | Optional token for the web installer. When set, /install asks for it, so
    | nobody else can claim a freshly uploaded site before you do.
    */
    'install_token' => env('PLATFORM_INSTALL_TOKEN'),

    /*
    | Folder for themes installed by the community (<folder>/<id>/theme.json).
    | Bundled themes live in resources/themes and cannot be overridden.
    */
    'themes_path' => env('PLATFORM_THEMES_PATH', base_path('themes')),

    /*
    | Languages a community can choose as its default (Admin → Branding).
    | Add a code here once its translation files exist in lang/.
    */
    'locales' => [
        'en' => 'English',
    ],
];
