---
type: map
title: McpExceptionSubscriber rewrites endpoint denials as JSON-RPC errors
description: >-
  On the mcp_server.handle route it converts AccessDenied and
  McpAuthorizationDenied into JSON-RPC -32001/-32002 with 401/403 and
  WWW-Authenticate.
tags:
  - http
  - auth
  - errors
  - jsonrpc
  - event-subscriber
kk_schema_version: 3
kk_id: map-exception-subscriber-json-rpc-rewrite
kk_derived_from: []
kk_relates_to:
  - practice-auth-error-http-status-mapping
kk_depends_on: []
kk_confidence: high
---
MCP clients cannot parse Drupal's HTML access-denied page, so `McpExceptionSubscriber` (`src/EventSubscriber/McpExceptionSubscriber.php`) intercepts `KernelEvents::EXCEPTION` and rewrites the response. It bails out immediately unless the current route is `mcp_server.handle`, so it never affects the rest of the site.

It handles two throwables:

- `AccessDeniedHttpException` — the route's `_permission: 'access mcp server'` requirement denied the request.
- `McpAuthorizationDeniedException` — thrown inside the SDK request lifecycle; its carried `httpStatus` is used verbatim and the denial is logged at info level.

The response body is a JSON-RPC envelope echoing the inbound request `id`. Anonymous denials become HTTP 401 with error code `-32001` and `WWW-Authenticate: Bearer realm="mcp_server"`; authenticated denials become HTTP 403 with `-32002` and `WWW-Authenticate: Bearer error="insufficient_scope"`. The codes are chosen to match the OAuth2 companion project's own subscriber so the two agree on the contract.

It subscribes at priority 80, deliberately ahead of core's `AuthenticationSubscriber` (75), so it sees the original `AccessDeniedHttpException` rather than the `UnauthorizedHttpException` core swaps in for challenge-providing auth providers. Two paths bypass it entirely: the SDK 0.5+ `AuthorizationMiddleware` returns its own PSR-7 response inline and never throws.

When changing this, keep the priority above 75 and keep the error codes aligned with the OAuth2 companion — see [[practice-auth-error-http-status-mapping]].
