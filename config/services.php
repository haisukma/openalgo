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

    // config/services.php

    // ...
    'twelvedata' => [
        'key' => env('TWELVE_DATA_API_KEY'),

    ],

    'alphavantage' => [
        'key'  => env('ALPHAVANTAGE_API_KEY'),
        'base' => env('ALPHAVANTAGE_BASE', 'https://www.alphavantage.co/query'),
        'cache_ttl'         => (int) env('ALPHAVANTAGE_CACHE_TTL', 60),
    ],

    'finnhub' => [
        'token' => env('FINNHUB_TOKEN'),
        'base'  => env('FINNHUB_BASE', 'https://finnhub.io/api/v1'),
    ],

    'openai' => [
        'key'       => env('OPENAI_API_KEY', ''),
        'base'      => rtrim(env('OPENAI_BASE_URL', 'https://api.openai.com'), '/'),
        'model'     => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'cache_ttl' => (int) env('AI_OPENAI_CACHE_TTL', 0), // <-- opsional
    ],
    
    'fred' => [
        'key' => env('FRED_API_KEY'),
    ],


];
