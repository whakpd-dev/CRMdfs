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

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN', '8669898824:AAGn6YVHWf7_aWiDrVEDF0jaE1t0o9jVzoQ'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME', 'TaskerMainBot'),
    ],

    '1c' => [
        'api_url' => env('ONE_C_API_URL', 'http://omsk.24ff.su/UT'),
        'api_token' => env('ONE_C_API_TOKEN'),
        'allowed_ips' => explode(',', env('ONE_C_ALLOWED_IPS', '')),
    ],
];
