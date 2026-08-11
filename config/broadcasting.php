<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | Kept internal/dormant for V1 — the kitchen board and order-tracking front
    | ends poll via HTTP (see docs/roadmap.md #2 "Real-time push").
    | When wiring Laravel Reverb/Echo, install the packages and uncomment the
    | 'reverb' connection below, then set the BROADCAST_CONNECTION env var.
    |
    */

    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [

        'null' => [
            'driver' => 'null',
        ],

        /*
        |--------------------------------------------------------------------------
        | Laravel Reverb
        |--------------------------------------------------------------------------
        |
        | Reverb driver for WebSocket broadcasting. Install with:
        |   composer require laravel/reverb
        |   php artisan reverb:install
        |
        */
        'reverb' => [
            'driver' => 'reverb',
            'ping_interval' => 10,
            'ping_timeout' => 60,
            'max_message_size' => 32_768,
            'host' => env('REVERB_SERVER_HOST', '0.0.0.0'),
            'port' => env('REVERB_SERVER_PORT', 8080),
            'scheme' => env('REVERB_SERVER_SCHEME', 'http'),
            'app_id' => env('REVERB_APP_ID'),
            'app_key' => env('REVERB_APP_KEY'),
            'app_secret' => env('REVERB_APP_SECRET'),
            'options' => [
                'tls' => [],
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

    ],

];
