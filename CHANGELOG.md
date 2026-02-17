# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial release of OtelCommon PHP Library
- OtelLogger with Monolog integration
- OTLP Handler for OpenTelemetry Collector export
- OpenSearch/Elasticsearch compatible log formatting
- Laravel Service Provider integration
- PSR-3 logger interface compatibility
- Environment variable configuration
- Enrichment processor for service/host metadata
- Helper functions for quick logging
- Examples for vanilla PHP and Laravel
- Comprehensive documentation

### Features
- ✅ PHP 8.1, 8.2, 8.3 support
- ✅ OTLP/HTTP protocol export
- ✅ C# Common_lib compatible index naming
- ✅ Trace context propagation support
- ✅ Exception logging with full stack traces
- ✅ Automatic service metadata enrichment

## [1.0.0] - 2024-02-12

### Added
- Initial stable release
- Core functionality:
  - OtelLogger
  - OtelConfig
  - OtlpHandler
  - OpenSearchFormatter
  - EnrichmentProcessor
- Framework integrations:
  - Laravel Service Provider
- Documentation:
  - README.md
  - QUICKSTART.md
  - Examples

---

## Roadmap

### v1.1.0 (Planned)
- [ ] Symfony Bundle integration
- [ ] PHPUnit tests
- [ ] CI/CD with GitHub Actions
- [ ] Packagist publication

### v1.2.0 (Planned)
- [ ] OpenTelemetry Tracing SDK integration
- [ ] Span context automatic injection
- [ ] W3C Trace Context support

### v1.3.0 (Planned)
- [ ] OpenTelemetry Metrics support
- [ ] Prometheus exporter
- [ ] Custom metric collectors

### v2.0.0 (Future)
- [ ] Full OpenTelemetry SDK integration
- [ ] Automatic instrumentation
- [ ] Performance optimizations

---

[Unreleased]: https://github.com/invoitrade/otel-common-php/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/invoitrade/otel-common-php/releases/tag/v1.0.0
