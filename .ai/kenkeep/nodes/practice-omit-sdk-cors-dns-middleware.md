---
schema_version: 2
id: practice-omit-sdk-cors-dns-middleware
title: Omit SDK CORS and DNS-rebinding middleware from HTTP transport
kind: practice
tags:
  - http
  - cors
  - middleware
  - transport
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Drupal already owns CORS and Host validation; leaving the SDK middleware in
  produces duplicate CORS headers and 403s.
---
`McpServerController::handle()` configures `StreamableHttpTransport` with only the `ProtocolVersionMiddleware`. The SDK's default CORS and DNS-rebinding middleware are intentionally omitted.

Rationale: Drupal already owns CORS (`McpCorsConfigPass`) and Host validation (`trusted_host_patterns`). Leaving the SDK middleware in would emit duplicate CORS headers and 403 every non-localhost Host request.
