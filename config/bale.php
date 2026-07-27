<?php
return [
    'name' => env('BALE_BOT_NAME', 'BitmosisBot'),
    'token' => env('BALE_BOT_TOKEN'),
    'ids' => array_values(array_filter(array_map('trim', explode(',', env('BALE_CHAT_IDS', ''))))),
    'proxy' => [
        'url' => env('BALE_PROXY_URL'),
        'enabled' => env('BALE_PROXY_ENABLED', false),
    ],
];
