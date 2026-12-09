<?php

declare(strict_types=1);

// Browsers may call the API from these origins, e.g. "https://*.example.com".
// Empty: only the same origin, as behind a gateway that serves the frontends too.
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('QR_CORS_ORIGINS', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Accept', 'Accept-Language'],
    'exposed_headers' => ['Content-Disposition'],
    'max_age' => 86400,
    'supports_credentials' => false,
];
