<?php

return [
    'api_key' => env('UFRIENDS_API_KEY', ''),
    'base_url' => env('UFRIENDS_BASE_URL', 'https://www.ufriends.com.ng/api/v1'),
    'timeout' => (int) env('UFRIENDS_TIMEOUT', 30),
    'max_retries' => (int) env('UFRIENDS_MAX_RETRIES', 2),
    'webhook_secret' => env('UFRIENDS_WEBHOOK_SECRET', ''),
];
