<?php

declare(strict_types=1);

if (!function_exists('otel_logger')) {
    /**
     * Get the OtelLogger instance from container (if available)
     *
     * @return \Invoitrade\OtelCommon\OtelLogger|null
     */
    function otel_logger(): ?\Invoitrade\OtelCommon\OtelLogger
    {
        // Try to get from Laravel container
        if (function_exists('app') && app()->bound(\Invoitrade\OtelCommon\OtelLogger::class)) {
            return app(\Invoitrade\OtelCommon\OtelLogger::class);
        }

        return null;
    }
}

if (!function_exists('otel_log')) {
    /**
     * Quick log helper function
     *
     * @param mixed $level
     * @param string $message
     * @param array $context
     * @return void
     */
    function otel_log(mixed $level, string $message, array $context = []): void
    {
        $logger = otel_logger();
        if ($logger) {
            $logger->log($level, $message, $context);
        }
    }
}

if (!function_exists('otel_info')) {
    /**
     * Log info message
     */
    function otel_info(string $message, array $context = []): void
    {
        otel_log('info', $message, $context);
    }
}

if (!function_exists('otel_error')) {
    /**
     * Log error message
     */
    function otel_error(string $message, array $context = []): void
    {
        otel_log('error', $message, $context);
    }
}
