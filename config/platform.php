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
    | Languages a community can choose as its default (Admin → Branding).
    | Add a code here once its translation files exist in lang/.
    */
    'locales' => [
        'en' => 'English',
    ],
];
