<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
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

    /*
    |--------------------------------------------------------------------------
    | GMO Payment Gateway (GMOPG)
    |--------------------------------------------------------------------------
    */

    'gmopg' => [
        'shop_id' => env('GMOPG_SHOP_ID'),
        'shop_password' => env('GMOPG_SHOP_PASSWORD'),
        'site_id' => env('GMOPG_SITE_ID'),
        'site_password' => env('GMOPG_SITE_PASSWORD'),
        'api_url' => env('GMOPG_API_URL', 'https://pt01.mul-pay.jp'),
        'webhook_secret' => env('GMOPG_WEBHOOK_SECRET'),
        '3ds_enabled' => env('GMOPG_3DS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | GA4 & GTM Server-Side
    |--------------------------------------------------------------------------
    */

    'ga4' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID'),
        'api_secret' => env('GA4_API_SECRET'),
    ],

    'gtm' => [
        'server_side_endpoint' => env('GTM_SS_ENDPOINT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CMP (Consent Management Platform)
    |--------------------------------------------------------------------------
    */

    'cmp' => [
        'provider' => env('CMP_PROVIDER', 'onetrust'),
        'domain_script_id' => env('CMP_DOMAIN_SCRIPT_ID'),
    ],

];
