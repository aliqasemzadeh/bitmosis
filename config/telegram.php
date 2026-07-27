<?php
return [
    'name' => env('TELEGRAM_BOT_NAME', 'BitmosisBot'),
    'token' => env('TELEGRAM_BOT_TOKEN'),
    'ids' => array_values(array_filter(array_map('trim', explode(',', env('TELEGRAM_CHAT_IDS', ''))))),
    'proxy' => [
        'url' => env('TELEGRAM_PROXY_URL'),
        'enabled' => env('TELEGRAM_PROXY_ENABLED', false),
    ],
];
