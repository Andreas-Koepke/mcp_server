---
type: practice
title: Do not use the SDK's RequestEvent for authorization
description: >-
  Core ships no auth-aware middleware. RequestEvent subscribers cannot deny a
  call; register a PSR-15 transport middleware instead.
tags:
  - auth
  - events
  - extension
kk_schema_version: 3
kk_id: practice-authorization-via-requestevent
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Per-call authorization belongs in the PSR-15 transport stack. Core `mcp_server` intentionally ships no auth-aware middleware: the runtime is permissive at the protocol layer beyond the endpoint-level permission.

To enforce authorization, either install the OAuth2 companion project (for OAuth2 scope enforcement) or tag your own PSR-15 middleware with `mcp_server.transport_middleware` for your policy (role checks, allowlists, API keys, mTLS, etc.) and return the denial response from it directly.

For handshake-era protocols, the SDK dispatches `Mcp\Server\Event\RequestEvent` below `Protocol::doProcessInput()`, which wraps every message in `catch (\Throwable)`, logs at error level and answers JSON-RPC -32603. For protocol `2026-07-28`, `StatelessProtocol` fires it outside any guard (php-sdk#528), so the throw escapes to `McpServerController::handle()` and core answers with a 500. Either way a subscriber that throws cannot deny a call, it can only turn it into an internal error.
