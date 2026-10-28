---
type: practice
title: Add PSR-15 transport middleware via the mcp_server.transport_middleware tag
description: >-
  Tag a service with mcp_server.transport_middleware and a priority;
  TransportMiddlewareCollector passes the stack to StreamableHttpTransport.
tags:
  - http
  - middleware
  - transport
  - extension-point
kk_schema_version: 3
kk_id: practice-register-transport-middleware
kk_derived_from: []
kk_relates_to:
  - practice-omit-sdk-cors-dns-middleware
kk_depends_on: []
kk_confidence: high
---
Modules extend the HTTP transport's PSR-15 middleware stack by tagging a service, not by subclassing the controller:

```yaml
my_module.middleware.audit:
  class: Drupal\my_module\Middleware\AuditMiddleware
  tags:
    - { name: mcp_server.transport_middleware, priority: 50 }
```

The service must implement `Psr\Http\Server\MiddlewareInterface`. Drupal's `service_collector` pass feeds each tagged service to `TransportMiddlewareCollector::addMiddleware()` in descending priority order. Higher priority runs first.

Core tags none. Do not tag the SDK's `ProtocolVersionMiddleware`: the transport already applies it to handshake-era requests, and in the tagged stack it runs before the era is known, so it rejects every `2026-07-28` request.

`McpServerController::handle()` passes the collected middleware to `StreamableHttpTransport`. When nothing is tagged, it passes the SDK's `PassthroughMiddleware` instead, marking the empty stack as an intentional opt-out so the SDK does not log its empty-list warning ([php-sdk#523](https://github.com/modelcontextprotocol/php-sdk/issues/523)). If a module tags middleware, the controller passes that stack unchanged.

The SDK's CORS and DNS-rebinding middleware are deliberately not tagged — see [[practice-omit-sdk-cors-dns-middleware]].
