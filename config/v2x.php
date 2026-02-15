<?php

return [
    'master_secret' => env('V2X_MASTER_SECRET'),
    'clock_skew' => env('V2X_CLOCK_SKEW', 300), // 5 minutes
    'reg_token_ttl' => env('V2X_REG_TOKEN_TTL', 31536000), // 1 year
    'session_ttl' => env('V2X_SESSION_TTL', 3600), // 1 hour
    'nonce_ttl' => env('V2X_NONCE_TTL', 300), // 5 minutes
];
