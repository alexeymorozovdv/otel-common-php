# OtelCommon PHP Library

> Unified OpenTelemetry logging, tracing, and metrics library for PHP
> Compatible with C# Common_lib approach

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

## 🎯 Features

- ✅ **Unified Logging**: Monolog-based logging with OpenTelemetry integration
- ✅ **OTLP Export**: Direct export to OpenTelemetry Collector via OTLP/HTTP
- ✅ **OpenSearch Compatible**: Log format compatible with OpenSearch/Elasticsearch
- ✅ **C# Common_lib Compatibility**: Same index structure and namespace conventions
- ✅ **Framework Integration**: Laravel Service Provider included
- ✅ **PSR-3 Compatible**: Standard PHP logger interface
- ✅ **Multi-version PHP**: Supports PHP 8.1, 8.2, 8.3

---

## 📦 Installation

```bash
composer require invoitrade/otel-common-php
```

---

## 🚀 Quick Start

### Vanilla PHP

```php
<?php
require 'vendor/autoload.php';

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;

// Create configuration
$config = OtelConfig::fromEnv(); // From environment variables

// Or with custom config
$config = new OtelConfig([
    'service' => [
        'name' => 'my-php-app',
        'version' => '1.0.0',
    ],
    'otlp' => [
        'endpoint' => 'http://localhost:4318',
    ],
]);

// Create logger
$logger = new OtelLogger($config);

// Start logging!
$logger->info('Application started', [
    'user_id' => 123,
]);

$logger->error('Database error', [
    'query' => 'SELECT * FROM users',
    'error' => 'Connection timeout',
]);
```

---

## 🔧 Laravel Integration

### 1. Register Service Provider

```php
// config/app.php
'providers' => [
    // ...
    \Invoitrade\OtelCommon\Integrations\Laravel\OtelServiceProvider::class,
],
```

### 2. Publish Configuration

```bash
php artisan vendor:publish --provider="Invoitrade\OtelCommon\Integrations\Laravel\OtelServiceProvider"
```

### 3. Configure Environment

```env
# .env
OTEL_SERVICE_NAME=my-laravel-app
OTEL_SERVICE_VERSION=1.0.0
OTEL_EXPORTER_OTLP_ENDPOINT=http://localhost:4318
LOG_LEVEL=info
```

### 4. Use in Controllers

```php
use Invoitrade\OtelCommon\OtelLogger;

class UserController extends Controller
{
    public function __construct(private OtelLogger $logger)
    {
    }

    public function store(Request $request)
    {
        $this->logger->info('User creation requested', [
            'data' => $request->all(),
        ]);

        // Business logic...

        $this->logger->info('User created', ['user_id' => $user->id]);

        return response()->json($user);
    }
}
```

---

## ⚙️ Configuration

### Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `OTEL_SERVICE_NAME` | `php-app` | Service name |
| `OTEL_SERVICE_VERSION` | `1.0.0` | Service version |
| `OTEL_SERVICE_NAMESPACE` | (auto) | Service namespace |
| `OTEL_DEPLOYMENT_ENVIRONMENT` | `production` | Environment (prod/dev/staging) |
| `OTEL_EXPORTER_OTLP_ENABLED` | `true` | Enable OTLP export |
| `OTEL_EXPORTER_OTLP_ENDPOINT` | `http://localhost:4318` | OTLP Collector endpoint |
| `LOG_LEVEL` | `info` | Log level (debug/info/warning/error) |
| `LOG_FILE_ENABLED` | `false` | Enable file logging |
| `LOG_CONSOLE_ENABLED` | `true` | Enable console logging |

### Configuration via Code

```php
$config = new OtelConfig([
    'service' => [
        'name' => 'my-app',
        'version' => '2.0.0',
        'namespace' => 'MyCompany.MyApp',
    ],
    'deployment' => [
        'environment' => 'staging',
    ],
    'otlp' => [
        'enabled' => true,
        'endpoint' => 'http://otel-collector:4318',
        'timeout' => 10,
    ],
    'logging' => [
        'level' => 'debug',
        'file_enabled' => true,
        'file_path' => '/var/log/app/app.log',
    ],
]);
```

---

## 📊 Log Format

Logs are formatted for OpenSearch/Elasticsearch with C# Common_lib compatibility:

```json
{
  "@timestamp": "2024-02-12T10:30:45.123456+00:00",
  "service": {
    "name": "my-php-app",
    "version": "1.0.0",
    "namespace": "MyPhpApp"
  },
  "deployment": {
    "environment": "production"
  },
  "host": {
    "name": "web-server-01",
    "ip": "192.168.1.100"
  },
  "level": "INFO",
  "message": "User logged in",
  "trace_id": "4bf92f3577b34da6a3ce929d0e0e4736",
  "span_id": "00f067aa0ba902b7",
  "context": {
    "user_id": 123,
    "action": "login"
  },
  "_index": "otel-logs-2024.02.12"
}
```

### Index Naming Convention

OpenSearch compatible format:
```
otel-logs-{YYYY.MM.DD}
```

**Index Pattern:** `otel-logs-*`

Examples:
- `otel-logs-2024.02.12`
- `otel-logs-2024.02.13`

Service identification is done through `service.name`, `service.namespace`, and `deployment.environment` fields within the log document.

---

## 🔗 OpenTelemetry Integration

### Trace Context

```php
// Log with trace context
$logger->logWithTrace(
    'info',
    'Processing payment',
    $traceId,  // from OpenTelemetry context
    $spanId,   // from OpenTelemetry context
    ['amount' => 100.50]
);
```

### Exception Logging

```php
try {
    // ...
} catch (\Throwable $e) {
    $logger->logException($e, 'error', [
        'user_id' => $userId,
        'context' => 'payment_processing',
    ]);
}
```

---

## 🎨 Advanced Usage

### Custom Handlers

```php
use Monolog\Handler\StreamHandler;

$logger = new OtelLogger($config);
$monolog = $logger->getMonolog();

// Add custom handler
$monolog->pushHandler(new StreamHandler('custom.log'));
```

### Custom Processors

```php
$monolog->pushProcessor(function ($record) {
    $record->extra['custom_field'] = 'custom_value';
    return $record;
});
```

---

## 🔄 Comparison with C# Common_lib

| Feature | C# Common_lib | PHP OtelCommon |
|---------|---------------|----------------|
| Logger | Serilog | Monolog |
| Config | appsettings.json | OtelConfig / .env |
| DI | Microsoft.Extensions.DI | PSR-11 / Laravel Container |
| Tracing | OpenTelemetry.API | Monolog context |
| Exporter | OTLP HTTP | OTLP HTTP |
| Index Format | `otel-logs-{date}` | ✅ `otel-logs-*` |
| Namespace | Service.Namespace | ✅ Same (auto-derived) |
| PSR Compliance | - | ✅ PSR-3 |

---

## 📚 Examples

See [examples/](examples/) directory for:
- [Vanilla PHP](examples/vanilla-php/)
- [Laravel Integration](examples/laravel/)
- [Symfony Integration](examples/symfony/) (coming soon)

---

## 🧪 Testing

```bash
# Run tests
composer test

# Run with coverage
composer test:coverage

# Static analysis
composer analyse

# Code style check
composer cs:check

# Code style fix
composer cs:fix
```

---

## 🛠️ Development

```bash
# Clone repository
git clone https://github.com/invoitrade/otel-common-php.git
cd otel-common-php

# Install dependencies
composer install

# Run tests
composer test
```

---

## 📖 Requirements

- PHP 8.1, 8.2, or 8.3
- Composer 2.x
- OpenTelemetry Collector (for OTLP export)
- OpenSearch/Elasticsearch (optional, for log storage)

---

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

---

## 📄 License

MIT License. See [LICENSE](LICENSE) file for details.

---

## 🙏 Acknowledgments

- Built on top of [Monolog](https://github.com/Seldaek/monolog)
- OpenTelemetry Protocol specification
- Inspired by C# Common_lib architecture

---

## 📞 Support

- Documentation: [GitHub Wiki](https://github.com/invoitrade/otel-common-php/wiki)
- Issues: [GitHub Issues](https://github.com/invoitrade/otel-common-php/issues)
- Email: dev@invoitrade.com

---

**Made with ❤️ for unified observability across C# and PHP applications**
