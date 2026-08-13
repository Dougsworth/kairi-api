<?php

return [
    'minimax' => [
        'key' => env('MINIMAX_API_KEY'),
        'model' => env('MINIMAX_MODEL', 'MiniMax-M2'),
        'url' => env('MINIMAX_URL', 'https://api.minimax.io/v1/chat/completions'),
        // M2 is a reasoning model: its thinking counts against max_tokens and
        // varies run to run, so every call gets a second, roomier attempt.
        'timeout' => (int) env('MINIMAX_TIMEOUT', 120),
    ],

    'duffel' => [
        'key' => env('DUFFEL_API_KEY'),
        'url' => env('DUFFEL_URL', 'https://api.duffel.com'),
        'version' => 'v2',
        'timeout' => (int) env('DUFFEL_TIMEOUT', 60),
    ],

    /*
     * Per-IP, per-minute request ceilings. These mirror the limits the previous
     * API enforced, but Laravel's throttle middleware applies them across every
     * instance rather than per process.
     */
    'rate_limits' => [
        'extract' => 30,
        'plan' => 10,
        'chat' => 20,
        'flights' => 15,
        'confirm' => 10,
        'vendors' => 10,
        'contact' => 15,
    ],
];
