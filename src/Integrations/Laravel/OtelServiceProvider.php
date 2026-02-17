<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon\Integrations\Laravel;

use Illuminate\Support\ServiceProvider;
use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;
use Psr\Log\LoggerInterface;

/**
 * Laravel Service Provider for OtelLogger
 *
 * Register OtelLogger as a singleton and optionally replace Laravel's default logger
 */
class OtelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register OtelConfig as singleton
        $this->app->singleton(OtelConfig::class, function ($app) {
            return new OtelConfig([
                'service' => [
                    'name' => config('app.name', 'laravel-app'),
                    'version' => config('app.version', '1.0.0'),
                    'namespace' => config('otel.service.namespace'),
                ],
                'deployment' => [
                    'environment' => config('app.env', 'production'),
                ],
                'otlp' => [
                    'enabled' => config('otel.otlp.enabled', true),
                    'endpoint' => config('otel.otlp.endpoint', env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://localhost:4318')),
                    'protocol' => config('otel.otlp.protocol', 'http/json'),
                    'headers' => config('otel.otlp.headers', []),
                    'timeout' => config('otel.otlp.timeout', 10),
                ],
                'logging' => [
                    'level' => config('logging.level', env('LOG_LEVEL', 'info')),
                    'file_enabled' => config('otel.logging.file_enabled', false),
                    'file_path' => config('otel.logging.file_path', storage_path('logs/app.log')),
                    'console_enabled' => config('otel.logging.console_enabled', true),
                ],
                'tracing' => [
                    'enabled' => config('otel.tracing.enabled', true),
                    'sampler' => config('otel.tracing.sampler', 'always_on'),
                    'ratio' => config('otel.tracing.ratio', 1.0),
                ],
                'metrics' => [
                    'enabled' => config('otel.metrics.enabled', true),
                    'export_interval_millis' => config('otel.metrics.export_interval', 60000),
                ],
            ]);
        });

        // Register OtelLogger as singleton
        $this->app->singleton(OtelLogger::class, function ($app) {
            return new OtelLogger($app->make(OtelConfig::class));
        });

        // Optionally replace Laravel's default logger
        if (config('otel.replace_default_logger', false)) {
            $this->app->bind(LoggerInterface::class, function ($app) {
                return $app->make(OtelLogger::class)->getLogger();
            });

            // Also bind to 'log' for compatibility
            $this->app->bind('log', function ($app) {
                return $app->make(OtelLogger::class)->getLogger();
            });
        }
    }

    public function boot(): void
    {
        // Publish configuration file
        $this->publishes([
            __DIR__ . '/../../config/otel.php' => config_path('otel.php'),
        ], 'config');
    }
}
