---
type: map
title: 'HTTP /mcp and STDIO drush mcp:server entry points'
description: >-
  Two entry points run the same server: McpServerController serves /mcp (cookie
  auth); drush mcp:server runs it over STDIN/STDOUT.
tags:
  - http
  - stdio
  - controller
  - drush
kk_schema_version: 3
kk_id: map-http-and-stdio-entrypoints
kk_derived_from: []
kk_relates_to:
  - map-mcp-base-path-parameter
  - map-session-lock-per-mcp-session-id
  - practice-register-transport-middleware
  - map-exception-subscriber-json-rpc-rewrite
kk_depends_on: []
kk_confidence: high
---
**HTTP**: `McpServerController::handle()` (`src/Controller/McpServerController.php`) serves the `mcp_server.handle` route for `GET`, `POST`, `DELETE`, and `OPTIONS` using the `cookie` auth provider. The path defaults to `/mcp` but is a container parameter, not a constant — see [[map-mcp-base-path-parameter]].

The controller takes a per-session lock ([[map-session-lock-per-mcp-session-id]]), builds a `StreamableHttpTransport` from the injected PSR-7 request plus the collected middleware stack ([[practice-register-transport-middleware]]), and runs the server. Non-seekable (SSE) bodies are converted back to a streamed Symfony response; seekable ones are returned as PSR-7 directly.

It does **not** translate auth failures itself: `McpAuthorizationDeniedException` is rethrown unlogged and `McpExceptionSubscriber` shapes the JSON-RPC error response ([[map-exception-subscriber-json-rpc-rewrite]]).

**STDIO**: `drush mcp:server` (alias `mcps`) runs the same server over STDIN/STDOUT via `McpServerCommands` (`src/Drush/Commands/McpServerCommands.php`).
