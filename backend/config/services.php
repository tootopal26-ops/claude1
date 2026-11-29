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

    'alpha_upi' => [
        'base_url' => env('ALPHA_UPI_BASE_URL', 'https://alphaupi.site/api'),
        // The merchant token sent with every create-order / check-order-status call. A secret:
        // set it only in the deployed server's real .env.
        'user_token' => env('ALPHA_UPI_USER_TOKEN'),
        // Where the gateway sends the player after paying. Empty = this app's own /payment/return page.
        'redirect_url' => env('ALPHA_UPI_REDIRECT_URL'),
        'webhook_secret' => env('ALPHA_UPI_WEBHOOK_SECRET'),
    ],

];
