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
kk_relates_to:
  - map-cors-compiler-pass
  - practice-register-transport-middleware
kk_depends_on: []
kk_confidence: high
---
`McpServerController::handle()` configures `StreamableHttpTransport` from `TransportMiddlewareCollector::getMiddleware()`. Core tags `ProtocolVersionMiddleware` on mcp/sdk 0.7 only. When nothing is tagged, the controller passes a `PassThroughMiddleware` so mcp/sdk 0.8 treats the empty stack as an intentional opt-out without logging a warning. The SDK's default CORS and DNS-rebinding middleware are intentionally never tagged.

Rationale: Drupal already owns CORS (`McpCorsConfigPass` — see [[map-cors-compiler-pass]]) and Host validation (`trusted_host_patterns`). Leaving the SDK middleware in would emit duplicate CORS headers and 403 every non-localhost Host request.

The stack is extensible ([[practice-register-transport-middleware]]), so this is a standing rule about *what not to tag* rather than a claim that the stack has exactly one entry. A module that tags the SDK's CORS middleware reintroduces the duplicate-header bug.
