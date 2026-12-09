<?php

/*
|--------------------------------------------------------------------------
| Product & community identity
|--------------------------------------------------------------------------
|
| "Platform" values describe the software itself (codename Atlas, by
| Blipmade Ltd.). "Community" values describe the installation that runs it
| and are owned by the customer. Customer-facing views must use these keys
| instead of hard-coded brand names, domains or e-mail addresses.
|
*/

return [
    'platform' => [
        'name' => env('PLATFORM_NAME', 'Atlas'),
        'vendor' => 'Blipmade Ltd.',
        'version' => '0.1.0-dev',
        'url' => env('PLATFORM_URL'),
    ],

    'community' => [
        'name' => env('APP_NAME', 'Community'),
        'support_email' => env('SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS')),
        'show_powered_by' => (bool) env('SHOW_POWERED_BY', true),
    ],
];
