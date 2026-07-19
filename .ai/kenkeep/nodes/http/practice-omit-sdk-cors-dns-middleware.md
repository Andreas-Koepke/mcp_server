---
type: practice
title: Omit SDK CORS and DNS-rebinding middleware from HTTP transport
description: >-
  Drupal already owns CORS and Host validation; leaving the SDK middleware in
  produces duplicate CORS headers and 403s.
tags:
  - http
  - cors
  - middleware
  - transport
kk_schema_version: 3
kk_id: practice-omit-sdk-cors-dns-middleware
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`McpServerController::handle()` configures `StreamableHttpTransport` with only the `ProtocolVersionMiddleware`. The SDK's default CORS and DNS-rebinding middleware are intentionally omitted.

Rationale: Drupal already owns CORS (`McpCorsConfigPass`) and Host validation (`trusted_host_patterns`). Leaving the SDK middleware in would emit duplicate CORS headers and 403 every non-localhost Host request.
