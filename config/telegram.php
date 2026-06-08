<?php
return [
    'name' => 'BitmosisBot',
    'token' => env('TELEGRAM_BOT_TOKEN', '8134603998:AAFN2O20xpukffSx44aV0wgk2OraYW7wX-0'),
    'ids' => [
        '7689284719'
    ],
    'proxy' => [
        'url' => env('TELEGRAM_PROXY_URL'),
        'enabled' => env('TELEGRAM_PROXY_ENABLED', false),
    ],
];
