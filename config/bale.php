<?php

return [
    'name' => env('BALE_BOT_NAME', 'BitMosisBot'),
    'token' => env('BALE_BOT_TOKEN'),
    'ids' => array_values(array_filter(array_map('trim', explode(',', env('BALE_CHAT_IDS', ''))))),
    'webhook_secret' => env('BALE_WEBHOOK_SECRET'),
    'proxy' => [
        'url' => env('BALE_PROXY_URL'),
        'enabled' => env('BALE_PROXY_ENABLED', false),
    ],
];
