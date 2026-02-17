<?php

require __DIR__ . '/../../vendor/autoload.php';

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;

// Create configuration from environment variables
$config = OtelConfig::fromEnv();

// Or create with custom configuration
$config = new OtelConfig([
    'service' => [
        'name' => 'my-php-app',
        'version' => '1.0.0',
    ],
    'deployment' => [
        'environment' => 'production',
    ],
    'otlp' => [
        'endpoint' => 'http://localhost:4318',
    ],
]);

// Create logger
$logger = new OtelLogger($config);

// Basic logging
$logger->info('Application started', [
    'user_id' => 123,
    'action' => 'login',
]);

$logger->warning('High memory usage', [
    'memory_usage' => memory_get_usage(true),
]);

$logger->error('Database connection failed', [
    'host' => 'localhost',
    'port' => 5432,
]);

// Log with trace context (if you have trace/span IDs)
$logger->logWithTrace(
    'info',
    'Processing request',
    '4bf92f3577b34da6a3ce929d0e0e4736', // trace_id
    '00f067aa0ba902b7',                // span_id
    ['request_id' => 'req-123']
);

// Log exception
try {
    throw new \RuntimeException('Something went wrong');
} catch (\Throwable $e) {
    $logger->logException($e, 'error', [
        'user_id' => 123,
        'context' => 'payment_processing',
    ]);
}

// Use PSR-3 interface
$psrLogger = $logger->getLogger();
$psrLogger->info('Using PSR-3 interface');
