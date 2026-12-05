<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    | football-data.org (free plan: 10 requests per minute).
    | requests_per_minute is kept below the real quota as a safety margin.
    | sync_ttl_minutes: how long stored data is considered fresh before asking the API again.
    */
    'football_data' => [
        'token' => env('FOOTBALL_DATA_TOKEN'),
        'url' => env('FOOTBALL_DATA_URL', 'https://api.football-data.org/v4'),
        'timeout' => (int) env('FOOTBALL_DATA_TIMEOUT', 10),
        'requests_per_minute' => (int) env('FOOTBALL_DATA_REQUESTS_PER_MINUTE', 9),
        // Background jobs (shirt numbers) never use these, so users always have quota left.
        'reserved_for_users_per_minute' => (int) env('FOOTBALL_DATA_RESERVED_FOR_USERS', 3),
        'sync_ttl_minutes' => (int) env('FOOTBALL_DATA_SYNC_TTL_MINUTES', 1440),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
