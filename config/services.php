<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'steam' => [
        'client_id' => null,
        'client_secret' => env('STEAM_CLIENT_SECRET'),
        'redirect' => env('STEAM_REDIRECT_URI'),
        // Hosts allowed as the OpenID return target. APP_URL's host is always
        // allowed; extra hosts can be supplied as a comma-separated list.
        'allowed_hosts' => array_values(array_filter(array_merge(
            [parse_url((string) env('APP_URL'), PHP_URL_HOST), 'localhost'],
            array_map('trim', explode(',', (string) env('STEAM_ALLOWED_HOSTS', '')))
        ))),
    ],

    // Payment provider settings (PayPal Standard / IPN). Never hard-code
    // the merchant account; it belongs to each installation.
    'paypal' => [
        'receiver_email' => env('PAYPAL_RECEIVER_EMAIL'),
        'sandbox' => (bool) env('PAYPAL_SANDBOX', true),
    ],

    'steam_web' => [
        'api_key' => env('STEAM_WEB_API_KEY'),
    ],

    // Pterodactyl Panel integration
    'pterodactyl' => [
        // Panel host, e.g. https://control.example.com
        'host' => env('PTERODACTYL_HOST', null),
        // Application API key (ptla_...)
        'application_key' => env('PTERODACTYL_APPLICATION_KEY', null),
        // Optional Client API key (ptlc_...) for power/console actions
        'client_key' => env('PTERODACTYL_CLIENT_KEY', null),
    ],

    // Cloudflare Turnstile
    'turnstile' => [
        'sitekey' => env('TURNSTILE_SITEKEY'),
        'secret'  => env('TURNSTILE_SECRET'),
    ],


];
