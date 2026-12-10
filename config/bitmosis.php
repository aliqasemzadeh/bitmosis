<?php

return [
    'range_checker' => 60 * 12, // 1 hour × 60 minutes
    'ema_period' => 240,
    'taapi_api_key' => env('TAAPI_API_KEY'),
    'alerts' => [
        'sms', 'telegram', 'bale',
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

    // Minimum bounce % from dip to latest price required to confirm a buy
    'min_bounce_pct' => env('MIN_BOUNCE_PCT', 0.15),

    // After close/liquidate, require this many new records before opening again
    'entry_cooldown_records' => env('ENTRY_COOLDOWN_RECORDS', 5),

    // Take profit: close when NET profit (after round-trip fees) reaches this %
    'profit_target' => env('PROFIT_TARGET', 1.0),

    // Quick take profit: close when NET profit reaches this % (0 = disabled)
    'quick_profit_target' => env('QUICK_PROFIT_TARGET', 0),

    // Trailing stop: % pullback from high watermark (0 = disabled)
    'trailing_stop' => env('TRAILING_STOP', 0.5),

    // Liquidation: hard stop-loss percentage (negative) — close with loss if exceeded
    'liquidation_loss' => env('LIQUIDATION_LOSS', -1.0),

    // Pool 3502 spread factor (0.01% per swap). Round-trip = fee × 2, subtracted from gross profit %.
    'fee_percentage' => env('FEE_PERCENTAGE', 0.01),

    // Live Osmosis auto-trade (pool 3502: allUSDC <-> allBTC)
    'auto_trade' => [
        'enabled' => env('AUTO_TRADE_ENABLED', false),
        'node_binary' => env('OSMOSIS_NODE_BINARY', 'node'),
        'timeout' => env('OSMOSIS_TRADE_TIMEOUT', 120),
        'rpc' => env('OSMOSIS_RPC', 'https://rpc.osmosis.zone'),
        'lcd' => env('OSMOSIS_LCD', 'https://lcd.osmosis.zone'),
        'pool_id' => env('OSMOSIS_POOL_ID', 3502),
        'wallet_auth' => env('OSMOSIS_WALLET_AUTH', 'mnemonic'), // mnemonic | private_key
        'mnemonic' => env('OSMOSIS_MNEMONIC'),
        'private_key' => env('OSMOSIS_PRIVATE_KEY'),
        'slippage_bps' => env('OSMOSIS_SLIPPAGE_BPS', 100),
        'gas_fee' => env('OSMOSIS_GAS_FEE', '25000'),
        'gas_limit' => env('OSMOSIS_GAS_LIMIT', '500000'),
        'all_usdc_denom' => env(
            'OSMOSIS_ALL_USDC_DENOM',
            'factory/osmo147h5x9pcj7lm0cttlaefx6sqq5vdfnmwfcqxkmjd7exqm9gc7grqhr75m0/alloyed/allUSDC'
        ),
        'all_btc_denom' => env(
            'OSMOSIS_ALL_BTC_DENOM',
            'factory/osmo1z6r6qdknhgsc0zeracktgpcxf43j6sekq07nw8sxduc9lg0qjjlqfu25e3/alloyed/allBTC'
        ),
        // 1 allUSDC (6 decimals) for settings swap test
        'test_amount_usdc' => env('OSMOSIS_TEST_AMOUNT_USDC', '1000000'),
    ],
];
