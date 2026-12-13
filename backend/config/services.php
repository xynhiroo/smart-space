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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ai_service' => [
        'url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
        'token' => env('AI_SERVICE_TOKEN', ''),
        'timeout' => (int) env('AI_SERVICE_TIMEOUT', 30),
    ],

    'penru' => [
        'mode' => env('PENRU_MODE', 'hybrid'),
        'api_url' => env('PENRU_API_URL', 'https://peminjaman.polibatam.ac.id/api/dummy/v1'),
        'api_token' => env('PENRU_API_TOKEN', ''),
        'dummy_sandbox' => env('PENRU_DUMMY_SANDBOX', ''),
        'timeout' => (int) env('PENRU_API_TIMEOUT', 5),
        'fallback_file' => storage_path('app/penru/penru_clean.json'),
    ],

];
