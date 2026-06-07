<?php
return [
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN', '8134603998:AAFN2O20xpukffSx44aV0wgk2OraYW7wX-0'),
    'range_checker' => 119,
    'ema_period' => 200,
    'taapi_api_key' => env('TAAPI_API_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJjbHVlIjoiNjgyMzE4MjI4MDZmZjE2NTFlYzA1NzY5IiwiaWF0IjoxNzQ3MTMwNTIzLCJleHAiOjMzMjUxNTk0NTIzfQ.NZxAuB4-T4HxT_6LXLCEvBn5a6hvwdQ3K-2HtlftONE'),
    'alerts' => [
        'sms', 'telegram'
    ]
];
