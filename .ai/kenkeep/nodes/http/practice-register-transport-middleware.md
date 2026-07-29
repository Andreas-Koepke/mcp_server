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

The service must implement `Psr\Http\Server\MiddlewareInterface`. Drupal's `service_collector` pass feeds each tagged service to `TransportMiddlewareCollector::addMiddleware()` in descending priority order; `McpServerController::handle()` then passes `getMiddleware()` straight into `StreamableHttpTransport`. Higher priority runs first.

Core tags exactly one middleware: `mcp_server.middleware.protocol_version` (the SDK's `ProtocolVersionMiddleware`) at priority 100, so it validates `MCP-Protocol-Version` before anything a module adds. The SDK's CORS and DNS-rebinding middleware are deliberately not tagged — see [[practice-omit-sdk-cors-dns-middleware]].
