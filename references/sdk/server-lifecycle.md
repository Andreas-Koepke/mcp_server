# Server Lifecycle

How an MCP server instance is created, configured, and serves a request.

## Build phase

`McpServerFactory::create()` (`src/McpServerFactory.php`) uses the SDK builder:

```php
Server::builder()
  ->setServerInfo($name, $version)
  ->setPaginationLimit($limit)
  ->setLogger($logger)
  ->setSession($sessionStore)
  ->build();
```

Settings come from `mcp_server.settings` config (`server_name`, `server_version`,
`pagination_limit`, `session_ttl`).

The `mcp_server.server` service is **not shared** — a fresh `Server` is created per
request. The factory itself (`mcp_server.server.factory`) is shared.

During build, three capability types are registered with the SDK:
- Tools via `addTool()` with dummy handlers (dispatch is intercepted, see
  [tool-dispatch.md](tool-dispatch.md))
- Prompts via `PromptConfigLoader` (see [prompt-registration.md](prompt-registration.md))
- Resources via `addResourceTemplate()` with URI patterns

## HTTP request handling

`McpServerController::handle()` (`src/Controller/McpServerController.php`) serves
`/_mcp` (GET + POST). Auth providers: `cookie`, `oauth2`.

1. Converts Symfony `Request` to PSR-7
2. Passes to `StreamableHttpTransport` from the SDK
3. Inspects response for auth error markers, converts to HTTP 401/403
4. Converts PSR-7 response back to Symfony

## STDIO

`drush mcp:server` (alias `mcps`) runs the same server over STDIN/STDOUT via
`McpServerCommands` (`src/Commands/McpServerCommands.php`).
