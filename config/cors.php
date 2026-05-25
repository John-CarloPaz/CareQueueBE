<?php

$explicitOrigins = array_values(array_filter(array_map(
    static fn (string $origin) => trim($origin),
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

$allowedOrigins = $explicitOrigins;

// Secure default: only provide localhost defaults in local dev.
if (empty($allowedOrigins) && env('APP_ENV') === 'local') {
    $allowedOrigins = array_values(array_filter([
        'http://localhost:5173',
        (string) env('CAREQUEUE_FRONTEND_URL', ''),
    ]));
}

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | This file determines what cross-origin operations may execute in web
    | browsers. By default, we only enable CORS for API routes.
    |
    | For local development, set:
    |   CORS_ALLOWED_ORIGINS=http://localhost:5173,http://localhost:5143
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 600,

    // Using Bearer tokens (Authorization header), not cookies.
    'supports_credentials' => false,
];
