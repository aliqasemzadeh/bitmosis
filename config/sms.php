<?php

return [
    'url' => env('SMS_API_URL', 'https://srscrm.ir/api/sms/send'),
    'name' => env('SMS_GATEWAY'),
    'token' => env('SMS_API_KEY'),
    'ids' => array_values(array_filter(array_map('trim', explode(',', env('SMS_RECIPIENTS', ''))))),
    'proxy' => [
        'url' => env('SMS_PROXY_URL'),
        'enabled' => env('SMS_PROXY_ENABLED', false),
    ],
];
