<?php
return [
    'range_checker' => 1440, // 24 hours × 60 minutes
    'ema_period' => 240,
    'taapi_api_key' => env('TAAPI_API_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJjbHVlIjoiNjgyMzE4MjI4MDZmZjE2NTFlYzA1NzY5IiwiaWF0IjoxNzQ3MTMwNTIzLCJleHAiOjMzMjUxNTk0NTIzfQ.NZxAuB4-T4HxT_6LXLCEvBn5a6hvwdQ3K-2HtlftONE'),
    'alerts' => [
        'sms', 'telegram', 'bale'
    ],
    'proxy' => [
        'url' => env('HTTP_PROXY_URL'),
        'enabled' => env('HTTP_PROXY_ENABLED', false),
    ],
    'price_proxy' => [
        'url' => env('PRICE_PROXY_URL'),
        'enabled' => env('PRICE_PROXY_ENABLED', false),
    ],
    'per_page' => 10,
];
