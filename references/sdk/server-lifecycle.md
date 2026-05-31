# Server Lifecycle

How an MCP server instance is created, configured, and serves a request.

## Build phase

`McpServerFactory::create()` (`src/McpServerFactory.php`) uses the SDK builder:

```php
Server::builder()
  ->setServerInfo($name, $version)
  ->setPaginationLimit($limit)
  ->setLogger($logger)
  ->setEventDispatcher($eventDispatcher)
  ->setSession($sessionStore)
  ->build();
```

Settings come from `mcp_server.settings` config (`server_name`, `server_version`,
`pagination_limit`).

The `mcp_server.server` service is **not shared** -- a fresh `Server` is created per
request. The factory itself (`mcp_server.server.factory`) is shared.

### Factory dependencies

The factory takes plugin managers directly (no intermediate bridge services):

| Dependency | Purpose |
|------------|---------|
| `ToolPluginManager` | Tool registration and plugin instantiation |
| `ResourceTemplateProviderManager` | Resource template provider plugin discovery |
| `PromptArgumentCompletionProviderManager` | Prompt argument autocompletion |
| `NotificationProviderManager` | Notification plugin iteration (phase 1: empty) |
| `EntityTypeManagerInterface` | Loading `McpPromptConfig` entities |

### Capability registration

During build, four capability types are registered:

**Tools** -- `ToolPluginManager::getDefinitions()` returns typed
`Drupal\mcp_server\Definition\ToolDefinition` instances built by
`Tool::get()` (one per `#[Tool]` attribute), plus one per
`withDerivative()` clone for derivers.
`McpServerFactory::registerTools()` walks them, calls `createInstance()` for
each enabled plugin, validates the wire name, and registers the plugin via
`$builder->addTool(handler: $plugin, …)` reading typed properties
(`->label`, `->description`, `->inputSchema`, `->readOnly`, …). Each plugin
satisfies `Mcp\Server\Handler\RuntimeToolHandlerInterface`, so the SDK's
`ReferenceHandler` dispatches `CallToolRequest` directly to the plugin
(see [tool-dispatch.md](tool-dispatch.md)).

**Prompts** -- `McpServerFactory::registerPrompts()` loads enabled
`McpPromptConfig` entities via `EntityTypeManagerInterface` and registers each
through `$builder->add($prompt, $handler, $completionProviders)`
(see [prompt-registration.md](prompt-registration.md)).

**Resources** -- Enabled resource template provider plugins are loaded from the
`mcp_server.resource_template_providers` config object. Each plugin's `getResources()` output is
registered via `$builder->addResourceTemplate()` with URI patterns.

**Notifications** -- `NotificationProviderManager` is injected but currently
produces no registrations (phase 1 ships the contract only).

## HTTP request handling

`McpServerController::handle()` (`src/Controller/McpServerController.php`) serves
`/_mcp` (GET + POST). Auth provider: `cookie`.

1. Converts Symfony `Request` to PSR-7
2. Passes to `StreamableHttpTransport` from the SDK, configured with only the
   `ProtocolVersionMiddleware`. The SDK's default CORS and DNS-rebinding
   middleware are omitted because Drupal already owns CORS (`McpCorsConfigPass`)
   and Host validation (`trusted_host_patterns`); leaving them in would emit
   duplicate CORS headers and 403 every non-localhost Host.
3. Inspects response for auth error markers, converts to HTTP 401/403
4. Converts PSR-7 response back to Symfony

## STDIO

`drush mcp:server` (alias `mcps`) runs the same server over STDIN/STDOUT via
`McpServerCommands` (`src/Commands/McpServerCommands.php`).
