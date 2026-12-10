<?php

return [
    'name' => env('BALE_BOT_NAME', 'BitMosisBot'),
    'token' => env('BALE_BOT_TOKEN'),
    'webhook_secret' => env('BALE_WEBHOOK_SECRET'),
    'webhook_url' => env('BALE_WEBHOOK_URL'),
    'proxy' => [
        'url' => env('BALE_PROXY_URL'),
        'enabled' => env('BALE_PROXY_ENABLED', false),
    ],
];
