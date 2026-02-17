<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OpenTelemetry Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for OpenTelemetry logging, tracing, and metrics
    | Compatible with C# Common_lib approach
    |
    */

    'service' => [
        'name' => env('OTEL_SERVICE_NAME', env('APP_NAME', 'laravel-app')),
        'version' => env('OTEL_SERVICE_VERSION', '1.0.0'),
        'namespace' => env('OTEL_SERVICE_NAMESPACE'),
    ],

    'otlp' => [
        'enabled' => env('OTEL_EXPORTER_OTLP_ENABLED', true),
        'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://localhost:4318'),
        'protocol' => env('OTEL_EXPORTER_OTLP_PROTOCOL', 'http/json'),
        'headers' => [],
        'timeout' => env('OTEL_EXPORTER_OTLP_TIMEOUT', 10),
    ],

    'logging' => [
        'file_enabled' => env('LOG_FILE_ENABLED', false),
        'file_path' => env('LOG_FILE_PATH', storage_path('logs/app.log')),
        'console_enabled' => env('LOG_CONSOLE_ENABLED', true),
    ],

    'tracing' => [
        'enabled' => env('OTEL_TRACES_ENABLED', true),
        'sampler' => env('OTEL_TRACES_SAMPLER', 'always_on'),
        'ratio' => env('OTEL_TRACES_SAMPLER_ARG', 1.0),
    ],

    'metrics' => [
        'enabled' => env('OTEL_METRICS_ENABLED', true),
        'export_interval' => env('OTEL_METRIC_EXPORT_INTERVAL', 60000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Replace Default Logger
    |--------------------------------------------------------------------------
    |
    | Replace Laravel's default logger with OtelLogger
    |
    */
    'replace_default_logger' => env('OTEL_REPLACE_DEFAULT_LOGGER', false),
];
