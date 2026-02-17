<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon\Processors;

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Enrichment Processor
 *
 * Adds service, deployment, and host information to log records
 * Compatible with C# Common_lib enrichment approach
 */
class EnrichmentProcessor implements ProcessorInterface
{
    private OtelConfig $config;
    private array $cachedHostInfo;

    public function __construct(OtelConfig $config)
    {
        $this->config = $config;
        $this->cachedHostInfo = $this->getHostInfo();
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        // Add service information
        $record->extra['service'] = [
            'name' => $this->config->getServiceName(),
            'version' => $this->config->getServiceVersion(),
            'namespace' => $this->config->getServiceNamespace(),
        ];

        // Add deployment information
        $record->extra['deployment'] = [
            'environment' => $this->config->getEnvironment(),
        ];

        // Add host information
        $record->extra['host'] = $this->cachedHostInfo;

        // Add process information
        $record->extra['process'] = [
            'pid' => getmypid(),
        ];

        return $record;
    }

    private function getHostInfo(): array
    {
        return [
            'name' => gethostname() ?: 'unknown',
            'ip' => $this->getServerIp(),
        ];
    }

    private function getServerIp(): ?string
    {
        // Try different methods to get server IP
        if (isset($_SERVER['SERVER_ADDR'])) {
            return $_SERVER['SERVER_ADDR'];
        }

        if (isset($_SERVER['LOCAL_ADDR'])) {
            return $_SERVER['LOCAL_ADDR'];
        }

        // Try to get from hostname
        $hostname = gethostname();
        if ($hostname) {
            $ip = gethostbyname($hostname);
            if ($ip !== $hostname) {
                return $ip;
            }
        }

        return null;
    }
}
