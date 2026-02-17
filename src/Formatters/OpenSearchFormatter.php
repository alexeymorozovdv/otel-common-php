<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon\Formatters;

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Monolog\Formatter\NormalizerFormatter;
use Monolog\LogRecord;

/**
 * OpenSearch Formatter
 *
 * Formats logs for OpenSearch/Elasticsearch
 * Compatible with C# Common_lib index structure
 */
class OpenSearchFormatter extends NormalizerFormatter
{
    private OtelConfig $config;

    public function __construct(OtelConfig $config)
    {
        parent::__construct('Y-m-d\TH:i:s.uP');
        $this->config = $config;
    }

    public function format(LogRecord $record): string
    {
        $data = parent::format($record);

        $formatted = [
            // Timestamps
            '@timestamp' => $data['datetime'],
            'timestamp' => $data['datetime'],

            // Service information
            'service' => [
                'name' => $this->config->getServiceName(),
                'version' => $this->config->getServiceVersion(),
                'namespace' => $this->config->getServiceNamespace(),
            ],

            // Deployment
            'deployment' => [
                'environment' => $this->config->getEnvironment(),
            ],

            // Host information
            'host' => [
                'name' => $data['extra']['host']['name'] ?? gethostname(),
                'ip' => $data['extra']['host']['ip'] ?? ($_SERVER['SERVER_ADDR'] ?? null),
            ],

            // Log level
            'level' => $data['level_name'],
            'level_value' => $data['level'],

            // Message
            'message' => $data['message'],
            'message_template' => $data['context']['message_template'] ?? null,

            // OpenTelemetry tracing
            'trace_id' => $data['context']['trace_id'] ?? $data['extra']['trace_id'] ?? null,
            'span_id' => $data['context']['span_id'] ?? $data['extra']['span_id'] ?? null,
            'trace_flags' => $data['context']['trace_flags'] ?? $data['extra']['trace_flags'] ?? null,

            // Context and extra
            'context' => $data['context'],
            'extra' => $this->filterExtra($data['extra']),

            // Index name (for routing)
            '_index' => $this->config->getIndexName(),
        ];

        return $this->toJson($formatted) . "\n";
    }

    /**
     * Filter out internal fields from extra
     */
    private function filterExtra(array $extra): array
    {
        // Remove internal fields that are already in root level
        unset($extra['host'], $extra['service'], $extra['deployment'], $extra['trace_id'], $extra['span_id'], $extra['trace_flags']);
        return $extra;
    }
}
