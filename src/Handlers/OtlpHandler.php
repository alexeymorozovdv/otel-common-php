<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon\Handlers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Psr\Log\LogLevel;

/**
 * OTLP (OpenTelemetry Protocol) Handler for Monolog
 *
 * Exports logs to OpenTelemetry Collector via OTLP/HTTP
 */
class OtlpHandler extends AbstractProcessingHandler
{
    private Client $httpClient;
    private string $endpoint;
    private array $headers;

    public function __construct(
        string $endpoint,
        array $headers = [],
        int|string|Level $level = Level::Debug,
        bool $bubble = true
    ) {
        parent::__construct($level, $bubble);

        $this->endpoint = rtrim($endpoint, '/');
        $this->headers = array_merge([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], $headers);

        $this->httpClient = new Client([
            'timeout' => 5.0,
            'connect_timeout' => 2.0,
            'headers' => $this->headers,
        ]);
    }

    protected function write(LogRecord $record): void
    {
        $otlpPayload = $this->convertToOtlp($record);

        try {
            $this->httpClient->post(
                $this->endpoint . '/v1/logs',
                [
                    'json' => $otlpPayload,
                    'http_errors' => false,
                ]
            );
        } catch (GuzzleException $e) {
            // Fallback: log to error_log to avoid infinite loop
            error_log(sprintf(
                'Failed to send logs to OTLP endpoint %s: %s',
                $this->endpoint,
                $e->getMessage()
            ));
        }
    }

    /**
     * Convert Monolog record to OTLP Logs format
     * https://opentelemetry.io/docs/specs/otlp/
     */
    private function convertToOtlp(LogRecord $record): array
    {
        $serviceName = $record->extra['service']['name'] ?? 'php-app';
        $serviceVersion = $record->extra['service']['version'] ?? '1.0.0';
        $environment = $record->extra['deployment']['environment'] ?? 'production';

        return [
            'resourceLogs' => [
                [
                    'resource' => [
                        'attributes' => $this->buildResourceAttributes($serviceName, $serviceVersion, $environment, $record),
                    ],
                    'scopeLogs' => [
                        [
                            'scope' => [
                                'name' => 'invoitrade.otel-common-php',
                                'version' => '1.0.0',
                            ],
                            'logRecords' => [
                                [
                                    'timeUnixNano' => $this->toNanoTimestamp($record->datetime),
                                    'observedTimeUnixNano' => $this->toNanoTimestamp($record->datetime),
                                    'severityNumber' => $this->mapSeverityNumber($record->level),
                                    'severityText' => $record->level->getName(),
                                    'body' => [
                                        'stringValue' => $record->message,
                                    ],
                                    'attributes' => $this->buildLogAttributes($record),
                                    'traceId' => $this->getTraceId($record),
                                    'spanId' => $this->getSpanId($record),
                                    'flags' => $this->getTraceFlags($record),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function buildResourceAttributes(string $serviceName, string $serviceVersion, string $environment, LogRecord $record): array
    {
        $attributes = [
            ['key' => 'service.name', 'value' => ['stringValue' => $serviceName]],
            ['key' => 'service.version', 'value' => ['stringValue' => $serviceVersion]],
            ['key' => 'deployment.environment', 'value' => ['stringValue' => $environment]],
        ];

        if (isset($record->extra['service']['namespace'])) {
            $attributes[] = ['key' => 'service.namespace', 'value' => ['stringValue' => $record->extra['service']['namespace']]];
        }

        if (isset($record->extra['host']['name'])) {
            $attributes[] = ['key' => 'host.name', 'value' => ['stringValue' => $record->extra['host']['name']]];
        }

        if (isset($record->extra['host']['ip'])) {
            $attributes[] = ['key' => 'host.ip', 'value' => ['stringValue' => $record->extra['host']['ip']]];
        }

        return $attributes;
    }

    private function buildLogAttributes(LogRecord $record): array
    {
        $attributes = [];

        // Context attributes
        foreach ($record->context as $key => $value) {
            $attributes[] = [
                'key' => $key,
                'value' => $this->convertValue($value),
            ];
        }

        // Extra attributes (exclude service, host to avoid duplication)
        foreach ($record->extra as $key => $value) {
            if (!in_array($key, ['service', 'host', 'deployment'])) {
                $attributes[] = [
                    'key' => $key,
                    'value' => $this->convertValue($value),
                ];
            }
        }

        return $attributes;
    }

    private function convertValue(mixed $value): array
    {
        if (is_string($value)) {
            return ['stringValue' => $value];
        } elseif (is_int($value)) {
            return ['intValue' => $value];
        } elseif (is_float($value)) {
            return ['doubleValue' => $value];
        } elseif (is_bool($value)) {
            return ['boolValue' => $value];
        } elseif (is_array($value)) {
            return ['stringValue' => json_encode($value, JSON_UNESCAPED_UNICODE)];
        } elseif (is_null($value)) {
            return ['stringValue' => ''];
        }

        return ['stringValue' => (string) $value];
    }

    /**
     * Map Monolog level to OTLP Severity Number
     * https://opentelemetry.io/docs/specs/otel/logs/data-model/#field-severitynumber
     */
    private function mapSeverityNumber(Level $level): int
    {
        return match ($level) {
            Level::Debug => 5,       // DEBUG
            Level::Info => 9,        // INFO
            Level::Notice => 10,     // INFO2
            Level::Warning => 13,    // WARN
            Level::Error => 17,      // ERROR
            Level::Critical => 19,   // FATAL
            Level::Alert => 21,      // FATAL2
            Level::Emergency => 21,  // FATAL2
            default => 9,
        };
    }

    private function toNanoTimestamp(\DateTimeImmutable $datetime): string
    {
        return (string) ((int) ($datetime->getTimestamp() * 1_000_000_000) + (int) ($datetime->format('u') * 1000));
    }

    private function getTraceId(LogRecord $record): ?string
    {
        return $record->context['trace_id'] ?? $record->extra['trace_id'] ?? null;
    }

    private function getSpanId(LogRecord $record): ?string
    {
        return $record->context['span_id'] ?? $record->extra['span_id'] ?? null;
    }

    private function getTraceFlags(LogRecord $record): int
    {
        return $record->context['trace_flags'] ?? $record->extra['trace_flags'] ?? 0;
    }
}
