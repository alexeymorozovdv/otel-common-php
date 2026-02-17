# Installation Guide

## 📦 Requirements

- **PHP**: 8.1, 8.2, or 8.3
- **Composer**: 2.x or higher
- **Extensions** (recommended):
  - `ext-json` - JSON encoding/decoding
  - `ext-curl` - HTTP requests

---

## 🚀 Installation

### Option 1: Composer (Recommended)

```bash
composer require invoitrade/otel-common-php
```

### Option 2: Clone Repository (Development)

```bash
git clone https://github.com/invoitrade/otel-common-php.git
cd otel-common-php
composer install
```

---

## 🔧 Post-Installation Steps

### 1. Verify Installation

```bash
composer show invoitrade/otel-common-php
```

### 2. Check PHP Version

```bash
php -v
# Should be 8.1, 8.2, or 8.3
```

### 3. Check Required Extensions

```bash
php -m | grep -E '(json|curl)'
```

---

## 🎯 Framework-Specific Setup

### Laravel

#### 1. Register Service Provider

```php
// config/app.php
'providers' => [
    // ...
    \Invoitrade\OtelCommon\Integrations\Laravel\OtelServiceProvider::class,
],
```

#### 2. Publish Configuration

```bash
php artisan vendor:publish --provider="Invoitrade\OtelCommon\Integrations\Laravel\OtelServiceProvider"
```

This creates `config/otel.php`.

#### 3. Configure Environment

```env
# .env
OTEL_SERVICE_NAME="${APP_NAME}"
OTEL_EXPORTER_OTLP_ENDPOINT=http://localhost:4318
LOG_LEVEL=info
```

#### 4. Clear Config Cache

```bash
php artisan config:clear
php artisan cache:clear
```

---

### Vanilla PHP

#### 1. Create Configuration File

```php
// config/otel.php
<?php
return [
    'service' => [
        'name' => 'my-app',
        'version' => '1.0.0',
    ],
    'otlp' => [
        'endpoint' => 'http://localhost:4318',
    ],
];
```

#### 2. Load Configuration

```php
// bootstrap.php
require 'vendor/autoload.php';

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;

$config = new OtelConfig(require 'config/otel.php');
$logger = new OtelLogger($config);
```

---

## 🐳 Docker Setup

### OpenTelemetry Collector

```bash
# Run OTEL Collector
docker run -d \
  --name otel-collector \
  -p 4317:4317 \
  -p 4318:4318 \
  -v $(pwd)/otel-collector-config.yaml:/etc/otelcol/config.yaml \
  otel/opentelemetry-collector:latest
```

### Sample Collector Config

```yaml
# otel-collector-config.yaml
receivers:
  otlp:
    protocols:
      http:
        endpoint: 0.0.0.0:4318
      grpc:
        endpoint: 0.0.0.0:4317

exporters:
  logging:
    loglevel: debug

  opensearch:
    http:
      endpoint: http://opensearch:9200
    logs_index: logs

processors:
  batch:
    timeout: 10s

service:
  pipelines:
    logs:
      receivers: [otlp]
      processors: [batch]
      exporters: [logging, opensearch]
```

---

## ✅ Verify Installation

### Test Script

```php
<?php
// test.php
require 'vendor/autoload.php';

use Invoitrade\OtelCommon\Configuration\OtelConfig;
use Invoitrade\OtelCommon\OtelLogger;

$config = OtelConfig::fromEnv();
$logger = new OtelLogger($config);

$logger->info('Installation test successful!', [
    'php_version' => PHP_VERSION,
    'timestamp' => time(),
]);

echo "✓ OtelCommon PHP Library installed successfully!\n";
echo "✓ Logs should appear in OTEL Collector\n";
```

Run:
```bash
php test.php
```

---

## 🐛 Troubleshooting

### Issue: Composer install fails

**Solution:**
```bash
# Update Composer
composer self-update

# Clear cache
composer clear-cache

# Install with verbose output
composer install -vvv
```

### Issue: PHP version mismatch

**Solution:**
```bash
# Check installed PHP versions
php -v
php8.1 -v
php8.2 -v

# Use specific PHP version
/usr/bin/php8.2 composer.phar install
```

### Issue: Missing extensions

**Solution:**
```bash
# Ubuntu/Debian
sudo apt-get install php8.2-curl php8.2-json

# macOS (Homebrew)
brew install php@8.2

# Check extensions
php -m
```

### Issue: OTLP connection refused

**Solution:**
1. Check OTEL Collector is running:
   ```bash
   docker ps | grep otel-collector
   ```

2. Check endpoint is accessible:
   ```bash
   curl http://localhost:4318/v1/logs
   ```

3. Check firewall/network:
   ```bash
   telnet localhost 4318
   ```

---

## 📚 Next Steps

- [Quick Start Guide](QUICKSTART.md)
- [Configuration Guide](docs/CONFIGURATION.md)
- [Laravel Integration](examples/laravel/)
- [API Reference](docs/API.md)

---

## 💡 Tips

1. **Use environment variables** for configuration in production
2. **Enable console logging** during development for debugging
3. **Set log level to `debug`** to see all logs during development
4. **Use Docker Compose** for local OTEL Collector + OpenSearch stack

---

Need help? Check [Troubleshooting](docs/TROUBLESHOOTING.md) or open an [issue](https://github.com/invoitrade/otel-common-php/issues).
