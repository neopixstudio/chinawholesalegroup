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

    'google_drive' => [
        // Optional. Makes reading gallery folders more reliable (Google Cloud API key with Drive API enabled).
        'api_key' => env('GOOGLE_DRIVE_API_KEY'),
    ],

    '1688' => [
        // 1688.com open platform (open.1688.com). Create an app, then copy its keys here.
        'app_key' => env('ALIBABA_1688_APP_KEY'),
        'app_secret' => env('ALIBABA_1688_APP_SECRET'),
        // User token from the 1688 console. alibaba.product.get only works for the
        // account that granted the token, and expires after about 10 hours.
        'access_token' => env('ALIBABA_1688_ACCESS_TOKEN'),
        'base_url' => env('ALIBABA_1688_BASE_URL', 'https://gw.open.1688.com/openapi'),
        // 1688 prices are in CNY. Multiply by this rate, then add the markup percent.
        'price_rate' => (float) env('ALIBABA_1688_PRICE_RATE', 1),
        'markup_percent' => (float) env('ALIBABA_1688_MARKUP_PERCENT', 0),
    ],

    'voyage' => [
        // AI "find similar products" for search by photo. The key and score are set in
        // Admin → Settings → Images & photo search (applied by App\Support\SystemSettings).
        'key' => null,
        'model' => 'voyage-multimodal-3.5',
        'min_similarity' => 0.25,
    ],

];
