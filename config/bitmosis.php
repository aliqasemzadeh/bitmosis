<?php
return [
    'range_checker' => 60 * 12, // 1 hour × 60 minutes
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

    // Position management
    // How many consecutive rising candles after a dip to confirm a buy reversal
    'confirmation_candles' => env('CONFIRMATION_CANDLES', 2),

    // Take profit: close position when profit reaches this percentage
    'profit_target' => env('PROFIT_TARGET', 1.0),

    // Quick take profit: close position when profit reaches this percentage for small moves
    'quick_profit_target' => env('QUICK_PROFIT_TARGET', 0.1),

    // Trailing stop: disabled (set to 0 to skip trailing stop logic)
    'trailing_stop' => env('TRAILING_STOP', 0),

    // Liquidation: hard stop-loss percentage (negative) — close with loss if exceeded
    'liquidation_loss' => env('LIQUIDATION_LOSS', -1.0),

    // Fee percentage: to be deducted from profit
    'fee_percentage' => env('FEE_PERCENTAGE', 0.05),
];
