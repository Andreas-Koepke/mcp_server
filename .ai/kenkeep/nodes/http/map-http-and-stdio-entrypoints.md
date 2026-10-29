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

The controller builds a `StreamableHttpTransport` from the injected PSR-7 request plus the collected middleware stack ([[practice-register-transport-middleware]]), and runs the server, which locks the session itself ([[map-session-lock-per-mcp-session-id]]). Non-seekable (SSE) bodies are converted back to a streamed Symfony response; seekable ones are returned as PSR-7 directly.

It does **not** translate auth failures itself: `McpExceptionSubscriber` shapes the JSON-RPC error response for the route's permission denial ([[map-exception-subscriber-json-rpc-rewrite]]).

**STDIO**: `drush mcp:server <account>` (alias `mcps`) runs the same server over STDIN/STDOUT via `McpServerCommands` (`src/Drush/Commands/McpServerCommands.php`). The required `account` argument is a user name or numeric ID, with `0` meaning anonymous. The command switches to that account with `account_switcher` before `McpServerFactory::create()` runs and switches back in `finally`, so tool and resource handlers, which hold the account proxy, evaluate access as that user. Unknown and blocked accounts throw before the handshake. This is executor attribution rather than client authentication: the process launcher is the trust boundary, and the MCP client never picks the account.

One process, and one Drupal request, serve the whole client session. `StdioRequestTimeSubscriber` sets `REQUEST_TIME` to now on each SDK `RequestEvent` under the `cli` SAPI, so writes such as an entity's changed time carry the time of the call rather than the time the client connected (#3585953). `StdioRequestTimeTest` covers it.

An interact hook offers a laravel/prompts user search when the argument is omitted, guarded by `stream_isatty(STDIN)`. Under an MCP client STDIN is a pipe, so the hook returns without writing to STDOUT and Symfony reports the missing argument on STDERR. `tests/src/Kernel/Drush/McpServerCommandsTest.php` drives the real server over memory streams to cover the switch, restoration, and rejection paths.
