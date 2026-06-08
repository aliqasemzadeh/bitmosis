<?php

return [
    'name' => env('SMS_GATEWAY', '100001860'),
    'token' => env('SMS_API_KEY', 'sa3102705417:PFqzIaS3CAw1ptAQ2nWkMczMHmk6ou49VfXd'),
    'ids' => [
        '09177886099', '09177114358'
    ],
    'proxy' => [
        'url' => env('SMS_PROXY_URL'),
        'enabled' => env('SMS_PROXY_ENABLED', false),
    ],
];
