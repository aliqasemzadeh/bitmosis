<?php

return [
    'url' => env('SMS_API_URL', 'https://srscrm.ir/api/sms/send'),
    'name' => env('SMS_GATEWAY'),
    'token' => env('SMS_API_KEY'),
    'proxy' => [
        'url' => env('SMS_PROXY_URL'),
        'enabled' => env('SMS_PROXY_ENABLED', false),
    ],
];
