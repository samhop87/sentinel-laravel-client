<?php

return [
    'enabled' => env('SENTINEL_ENABLED', true),
    'endpoint' => env('SENTINEL_ENDPOINT'),
    'project_key' => env('SENTINEL_PROJECT_KEY'),
    'environment' => env('SENTINEL_ENVIRONMENT', env('APP_ENV', 'production')),
    'service_name' => env('SENTINEL_SERVICE_NAME', env('APP_NAME', 'laravel')),
    'timeout_ms' => (int) env('SENTINEL_TIMEOUT_MS', 2000),
    'capture_exceptions' => env('SENTINEL_CAPTURE_EXCEPTIONS', true),
    'capture_failed_jobs' => env('SENTINEL_CAPTURE_FAILED_JOBS', true),
];
