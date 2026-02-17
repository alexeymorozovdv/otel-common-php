<?php

declare(strict_types=1);

namespace Invoitrade\OtelCommon;

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\Formatters\OpenSearchFormatter;
use Invoitrade\OtelCommon\Handlers\OtlpHandler;
use Invoitrade\OtelCommon\Processors\EnrichmentProcessor;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Level;
use Psr\Log\LoggerInterface;

/**
 * OtelLogger - Unified OpenTelemetry Logger
 *
 * Wrapper around Monolog with OpenTelemetry support
 * Compatible with C# Common_lib logging approach
 */
class OtelLogger
{
    private Logger $logger;
    private OtelConfig $config;

    public function __construct(OtelConfig $config)
    {
        $this->config = $config;
        $this->logger = new Logger($config->getServiceName());

        $this->setupProcessors();
        $this->setupHandlers();
    }

    /**
     * Setup processors (enrichment)
     */
    private function setupProcessors(): void
    {
        // Add enrichment processor (service, deployment, host info)
        $this->logger->pushProcessor(new EnrichmentProcessor($this->config));

        // Add PID and memory usage
        $this->logger->pushProcessor(function ($record) {
            $record->extra['process']['memory_usage'] = memory_get_usage(true);
            $record->extra['process']['memory_peak'] = memory_get_peak_usage(true);
            return $record;
        });
    }

    /**
     * Setup handlers (where logs go)
     */
    private function setupHandlers(): void
    {
        $level = $this->mapLogLevel($this->config->getLogLevel());

        // OTLP Handler - export to OpenTelemetry Collector
        if ($this->config->isOtlpEnabled()) {
            $otlpHandler = new OtlpHandler(
                $this->config->getOtlpEndpoint(),
                $this->config->getOtlpHeaders(),
                $level,
                true
            );
            $this->logger->pushHandler($otlpHandler);
        }

        // File Handler - local file logging
        if ($this->config->isFileLoggingEnabled()) {
            $fileHandler = new StreamHandler(
                $this->config->getLogFilePath(),
                $level,
                true
            );
            $fileHandler->setFormatter(new OpenSearchFormatter($this->config));
            $this->logger->pushHandler($fileHandler);
        }

        // Console Handler - stdout logging
        if ($this->config->isConsoleLoggingEnabled()) {
            $consoleHandler = new StreamHandler(
                'php://stdout',
                $level,
                true
            );
            $consoleHandler->setFormatter(new OpenSearchFormatter($this->config));
            $this->logger->pushHandler($consoleHandler);
        }
    }

    /**
     * Get PSR-3 compatible logger
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Get Monolog logger (for advanced usage)
     */
    public function getMonolog(): Logger
    {
        return $this->logger;
    }

    // ========================================
    // PSR-3 Log Methods
    // ========================================

    public function emergency(string|\Stringable $message, array $context = []): void
    {
        $this->logger->emergency($message, $context);
    }

    public function alert(string|\Stringable $message, array $context = []): void
    {
        $this->logger->alert($message, $context);
    }

    public function critical(string|\Stringable $message, array $context = []): void
    {
        $this->logger->critical($message, $context);
    }

    public function error(string|\Stringable $message, array $context = []): void
    {
        $this->logger->error($message, $context);
    }

    public function warning(string|\Stringable $message, array $context = []): void
    {
        $this->logger->warning($message, $context);
    }

    public function notice(string|\Stringable $message, array $context = []): void
    {
        $this->logger->notice($message, $context);
    }

    public function info(string|\Stringable $message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    public function debug(string|\Stringable $message, array $context = []): void
    {
        $this->logger->debug($message, $context);
    }

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $this->logger->log($level, $message, $context);
    }

    // ========================================
    // Helper Methods
    // ========================================

    /**
     * Log with trace context
     */
    public function logWithTrace(
        mixed $level,
        string|\Stringable $message,
        ?string $traceId = null,
        ?string $spanId = null,
        array $context = []
    ): void {
        if ($traceId) {
            $context['trace_id'] = $traceId;
        }
        if ($spanId) {
            $context['span_id'] = $spanId;
        }

        $this->logger->log($level, $message, $context);
    }

    /**
     * Log exception with full context
     */
    public function logException(\Throwable $exception, mixed $level = Level::Error, array $context = []): void
    {
        $context['exception'] = [
            'class' => get_class($exception),
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ];

        $this->logger->log($level, $exception->getMessage(), $context);
    }

    /**
     * Map string log level to Monolog Level
     */
    private function mapLogLevel(string $level): Level
    {
        return match (strtolower($level)) {
            'debug' => Level::Debug,
            'info' => Level::Info,
            'notice' => Level::Notice,
            'warning', 'warn' => Level::Warning,
            'error' => Level::Error,
            'critical' => Level::Critical,
            'alert' => Level::Alert,
            'emergency' => Level::Emergency,
            default => Level::Info,
        };
    }
}
