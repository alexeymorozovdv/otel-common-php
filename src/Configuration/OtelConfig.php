<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon\Configuration;

/**
 * OpenTelemetry Configuration
 *
 * Unified configuration for logs, traces, and metrics
 * Compatible with C# Common_lib approach
 */
class OtelConfig
{
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = array_replace_recursive($this->getDefaults(), $config);
    }

    /**
     * Create config from environment variables
     */
    public static function fromEnv(): self
    {
        return new self([
            'service' => [
                'name' => self::env('OTEL_SERVICE_NAME', 'php-app'),
                'version' => self::env('OTEL_SERVICE_VERSION', '1.0.0'),
                'namespace' => self::env('OTEL_SERVICE_NAMESPACE'),
            ],
            'deployment' => [
                'environment' => self::env('APP_ENV', self::env('OTEL_DEPLOYMENT_ENVIRONMENT', 'production')),
            ],
            'otlp' => [
                'enabled' => self::env('OTEL_EXPORTER_OTLP_ENABLED', 'true') === 'true',
                'endpoint' => self::env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://localhost:4318'),
                'protocol' => self::env('OTEL_EXPORTER_OTLP_PROTOCOL', 'http/json'),
                'headers' => self::parseHeaders(self::env('OTEL_EXPORTER_OTLP_HEADERS', '')),
                'timeout' => (int) self::env('OTEL_EXPORTER_OTLP_TIMEOUT', '10'),
            ],
            'logging' => [
                'level' => self::env('LOG_LEVEL', 'info'),
                'file_enabled' => self::env('LOG_FILE_ENABLED', 'true') === 'true',
                'file_path' => self::env('LOG_FILE_PATH', '/var/log/app/app.log'),
                'console_enabled' => self::env('LOG_CONSOLE_ENABLED', 'true') === 'true',
            ],
            'tracing' => [
                'enabled' => self::env('OTEL_TRACES_ENABLED', 'true') === 'true',
                'sampler' => self::env('OTEL_TRACES_SAMPLER', 'always_on'),
                'ratio' => (float) self::env('OTEL_TRACES_SAMPLER_ARG', '1.0'),
            ],
            'metrics' => [
                'enabled' => self::env('OTEL_METRICS_ENABLED', 'true') === 'true',
                'export_interval_millis' => (int) self::env('OTEL_METRIC_EXPORT_INTERVAL', '60000'),
            ],
        ]);
    }

    private function getDefaults(): array
    {
        return [
            'service' => [
                'name' => 'php-app',
                'version' => '1.0.0',
                'namespace' => null,
            ],
            'deployment' => [
                'environment' => 'production',
            ],
            'otlp' => [
                'enabled' => true,
                'endpoint' => 'http://localhost:4318',
                'protocol' => 'http/json',
                'headers' => [],
                'timeout' => 10,
            ],
            'logging' => [
                'level' => 'info',
                'file_enabled' => false,
                'file_path' => '/var/log/app/app.log',
                'console_enabled' => true,
            ],
            'tracing' => [
                'enabled' => true,
                'sampler' => 'always_on',
                'ratio' => 1.0,
            ],
            'metrics' => [
                'enabled' => true,
                'export_interval_millis' => 60000,
            ],
        ];
    }

    // Service
    public function getServiceName(): string
    {
        return $this->config['service']['name'];
    }

    public function getServiceVersion(): string
    {
        return $this->config['service']['version'];
    }

    public function getServiceNamespace(): ?string
    {
        return $this->config['service']['namespace'] ?? $this->deriveNamespace($this->getServiceName());
    }

    // Deployment
    public function getEnvironment(): string
    {
        return $this->config['deployment']['environment'];
    }

    // OTLP
    public function isOtlpEnabled(): bool
    {
        return $this->config['otlp']['enabled'];
    }

    public function getOtlpEndpoint(): string
    {
        return rtrim($this->config['otlp']['endpoint'], '/');
    }

    public function getOtlpProtocol(): string
    {
        return $this->config['otlp']['protocol'];
    }

    public function getOtlpHeaders(): array
    {
        return $this->config['otlp']['headers'];
    }

    public function getOtlpTimeout(): int
    {
        return $this->config['otlp']['timeout'];
    }

    // Logging
    public function getLogLevel(): string
    {
        return strtolower($this->config['logging']['level']);
    }

    public function isFileLoggingEnabled(): bool
    {
        return $this->config['logging']['file_enabled'];
    }

    public function getLogFilePath(): string
    {
        return $this->config['logging']['file_path'];
    }

    public function isConsoleLoggingEnabled(): bool
    {
        return $this->config['logging']['console_enabled'];
    }

    // Tracing
    public function isTracingEnabled(): bool
    {
        return $this->config['tracing']['enabled'];
    }

    public function getTraceSampler(): string
    {
        return $this->config['tracing']['sampler'];
    }

    public function getTraceSamplerRatio(): float
    {
        return $this->config['tracing']['ratio'];
    }

    // Metrics
    public function isMetricsEnabled(): bool
    {
        return $this->config['metrics']['enabled'];
    }

    public function getMetricsExportInterval(): int
    {
        return $this->config['metrics']['export_interval_millis'];
    }

    /**
     * Get OpenSearch index name
     * Format: otel-logs-{date}
     * Pattern: otel-logs-*
     */
    public function getIndexName(?string $date = null): string
    {
        $date = $date ?? date('Y.m.d');
        return sprintf('otel-logs-%s', $date);
    }

    /**
     * Get OpenSearch index pattern
     */
    public function getIndexPattern(): string
    {
        return 'otel-logs-*';
    }

    /**
     * Derive namespace from service name
     * Example: bki_data_request_api -> BkiDataRequest
     */
    private function deriveNamespace(string $serviceName): string
    {
        $parts = explode('_', str_replace('-', '_', $serviceName));
        $namespace = implode('', array_map('ucfirst', $parts));
        return rtrim($namespace, 'Api');
    }

    /**
     * Get environment variable with fallback
     */
    private static function env(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }

    /**
     * Parse headers from string (e.g., "key1=value1,key2=value2")
     */
    private static function parseHeaders(string $headers): array
    {
        if (empty($headers)) {
            return [];
        }

        $parsed = [];
        $pairs = explode(',', $headers);

        foreach ($pairs as $pair) {
            $parts = explode('=', trim($pair), 2);
            if (count($parts) === 2) {
                $parsed[trim($parts[0])] = trim($parts[1]);
            }
        }

        return $parsed;
    }

    /**
     * Get all configuration
     */
    public function toArray(): array
    {
        return $this->config;
    }
}
