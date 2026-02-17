# Quick Start Guide

## 🚀 5-minute setup

### 1. Install via Composer

```bash
composer require invoitrade/otel-common-php
```

### 2. Create `.env` file

```env
OTEL_SERVICE_NAME=my-app
OTEL_EXPORTER_OTLP_ENDPOINT=http://localhost:4318
LOG_LEVEL=info
```

### 3. Basic Usage

```php
<?php
require 'vendor/autoload.php';

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;

// Setup
$config = OtelConfig::fromEnv();
$logger = new OtelLogger($config);

// Log!
$logger->info('Hello OpenTelemetry!', [
    'user' => 'John Doe',
]);
```

### 4. Run OpenTelemetry Collector (Docker)

```bash
docker run -d \
  --name otel-collector \
  -p 4317:4317 \
  -p 4318:4318 \
  otel/opentelemetry-collector:latest
```

### 5. Check logs

Visit your OpenSearch/Elasticsearch dashboard:
- Index Pattern: `otel-logs-*`
- Today's Index: `otel-logs-YYYY.MM.DD`
- Or check OTEL Collector logs: `docker logs otel-collector`

---

## 📖 Next Steps

- [Full Documentation](README.md)
- [Laravel Integration](examples/laravel/)
- [Advanced Configuration](docs/CONFIGURATION.md)

---

## ❓ Troubleshooting

### Logs not appearing?

1. Check OTEL Collector is running:
   ```bash
   curl http://localhost:4318/v1/logs
   ```

2. Check configuration:
   ```php
   var_dump($config->toArray());
   ```

3. Enable console logging:
   ```env
   LOG_CONSOLE_ENABLED=true
   ```

### Laravel integration not working?

1. Make sure Service Provider is registered in `config/app.php`
2. Publish config: `php artisan vendor:publish`
3. Clear config cache: `php artisan config:clear`

---

**That's it! You're ready to go! 🎉**
