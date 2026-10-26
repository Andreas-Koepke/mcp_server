---
type: map
title: Tool-call authorization via PSR-15 transport middleware
description: >-
  Authorization runs in the HTTP transport stack ahead of SDK dispatch; a
  tagged PSR-15 middleware answers denials with its own response.
tags:
  - auth
  - events
  - tools
  - extension-point
kk_schema_version: 3
kk_id: map-tool-authorization-extension-point
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Authorization for tool calls runs in the PSR-15 middleware stack that `McpServerController::handle()` hands to `StreamableHttpTransport`, ahead of SDK dispatch. Modules (custom code, or the OAuth2 companion project) register a middleware by tagging a service with `mcp_server.transport_middleware` and inspect the PSR-7 request there.

A denying middleware returns its own PSR-7 response instead of calling the next handler, so the denial never enters SDK dispatch and never reaches Drupal's kernel exception path. `Mcp\Event\RequestEvent` is not an authorization hook: up to mcp/sdk 0.8 the SDK catches every throwable per message and answers JSON-RPC -32603, and with php-sdk#528 the throw escapes to core as a 500, so throwing from a subscriber cannot deny a call.

Middleware sees only the call, so a tool it denies still appears in `tools/list`. To also hide it from a caller who may not call it, such as a token without the required scope, implement `hook_mcp_server_tool_access()` — see [[map-tool-plugin-interface-and-base]].
