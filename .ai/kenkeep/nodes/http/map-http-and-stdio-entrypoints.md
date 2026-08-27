---
type: map
title: 'HTTP /mcp, /mcp/{id} and STDIO drush mcp:server entry points'
description: >-
  McpServerController serves the resolved server at the base path and any
  enabled server at <base>/{id}; drush mcp:server runs the same build over
  STDIN/STDOUT with --server to pick one; drush mcp:tools lists the
  effective tool set.
tags:
  - http
  - stdio
  - controller
  - drush
  - routing
kk_schema_version: 3
kk_id: map-http-and-stdio-entrypoints
kk_derived_from: []
kk_relates_to:
  - map-server-resolver-chain
  - map-mcp-base-path-parameter
  - map-session-lock-per-mcp-session-id
  - practice-register-transport-middleware
  - map-exception-subscriber-json-rpc-rewrite
  - map-mcp-server-factory
kk_depends_on: []
kk_confidence: high
---
**HTTP**: `McpServerController::handle()` (`src/Controller/McpServerController.php`) serves two routes for `GET`, `POST`, `DELETE`, and `OPTIONS` using the `cookie` auth provider:

- `mcp_server.handle` at the base path (default `/mcp`) serves whichever server the resolver chain picks — see [[map-server-resolver-chain]].
- `mcp_server.handle_server` at `<base>/{mcp_server}` serves one `mcp_server` entity by machine name, upcast by the standard entity param converter. A disabled or unknown ID is a 404.

Both paths are container parameters, not constants — see [[map-mcp-base-path-parameter]]. `McpRouteSubscriber::ROUTES` lists both route names for code that needs to recognize an MCP request, such as `McpExceptionSubscriber`.

The controller resolves the server first (404 when nothing resolves), builds a `StreamableHttpTransport` from the injected PSR-7 request plus the collected middleware stack ([[practice-register-transport-middleware]]), asks `McpServerFactory` for a `Server` built from that entity ([[map-mcp-server-factory]]), and runs it; the server locks the session itself ([[map-session-lock-per-mcp-session-id]]). Non-seekable (SSE) bodies are converted back to a streamed Symfony response; seekable ones are returned as PSR-7 directly.

It does **not** translate auth failures itself: `McpExceptionSubscriber` shapes the JSON-RPC error response for the route's permission denial ([[map-exception-subscriber-json-rpc-rewrite]]).

**STDIO**: `drush mcp:server <account>` (alias `mcps`) runs the same server over STDIN/STDOUT via `McpServerCommands` (`src/Drush/Commands/McpServerCommands.php`). The required `account` argument is a user name or numeric ID, with `0` meaning anonymous. `--server=<id>` serves a named entity instead of the resolver chain's choice, which is the local-development way to switch between tool profiles without extra endpoints. The command switches to that account with `account_switcher` before it resolves the server and calls `McpServerFactory::create()`, and switches back in `finally`, so tool and resource handlers, which hold the account proxy, evaluate access as that user. Unknown and blocked accounts throw before the handshake. This is executor attribution rather than client authentication: the process launcher is the trust boundary, and the MCP client never picks the account.

One process, and one Drupal request, serve the whole client session. `StdioRequestTimeSubscriber` sets `REQUEST_TIME` to now on each SDK `RequestEvent` under the `cli` SAPI, so writes such as an entity's changed time carry the time of the call rather than the time the client connected (#3585953). `StdioRequestTimeTest` covers it.

An interact hook offers a laravel/prompts user search when the argument is omitted, guarded by `stream_isatty(STDIN)`. Under an MCP client STDIN is a pipe, so the hook returns without writing to STDOUT and Symfony reports the missing argument on STDERR. `tests/src/Kernel/Drush/McpServerCommandsTest.php` drives the real server over memory streams to cover the switch, restoration, and rejection paths.

**Listing**: `drush mcp:tools` (alias `mcpt`) prints the tools a server exposes as a Drush table (`--format=json` for scripts), taking the same `--server` option. It reads `McpServerFactory::exposedTools()`, the method the server build itself registers from, so the listing is the effective set after the server allowlist, each plugin's `isEnabled()`, name validation, and duplicate handling — the configured inventory. Per-account access (`checkAccess()`) is applied at registration time when a client connects, so a connecting account may see a subset of the listing. This is the answer to "what does a `tools: null` server actually expose?" — the config file cannot say, because that set depends on which modules are installed.

<!-- kk:related:start -->
# Related

- Related: [map-server-resolver-chain](/map-server-resolver-chain.md)
- Related: [map-mcp-base-path-parameter](/map-mcp-base-path-parameter.md)
- Related: [map-session-lock-per-mcp-session-id](/http/map-session-lock-per-mcp-session-id.md)
- Related: [practice-register-transport-middleware](/http/practice-register-transport-middleware.md)
- Related: [map-exception-subscriber-json-rpc-rewrite](/http/map-exception-subscriber-json-rpc-rewrite.md)
- Related: [map-mcp-server-factory](/map-mcp-server-factory.md)
<!-- kk:related:end -->
