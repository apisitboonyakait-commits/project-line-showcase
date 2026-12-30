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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'slip_verifier' => [
        'url' => env('SLIP_VERIFIER_URL', 'http://127.0.0.1:8001'),
        'token' => env('SLIP_VERIFIER_TOKEN', 'local-dev-secret'),
        'timeout' => (int) env('SLIP_VERIFIER_TIMEOUT', 25),
        'phash_threshold' => (int) env('SLIP_VERIFIER_PHASH_THRESHOLD', 6),
    ],

    'line' => [
        'channel_id' => env('LINE_CHANNEL_ID', ''),
        'channel_secret' => env('LINE_CHANNEL_SECRET', ''),
        'channel_access_token' => env('LINE_CHANNEL_ACCESS_TOKEN', ''),
        'liff_id' => env('LINE_LIFF_ID', ''),
        'login_channel_id' => env('LINE_LOGIN_CHANNEL_ID', ''),
    ],

];
