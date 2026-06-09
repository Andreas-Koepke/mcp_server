# Tool Dispatch

How a `tools/call` JSON-RPC request reaches a Drupal tool plugin.

`McpServerFactory::registerTools()` registers each enabled tool plugin
with the SDK builder via `Builder::addTool(handler: $plugin, …)`. The
plugin satisfies `Mcp\Server\Handler\RuntimeToolHandlerInterface`, so
the SDK's `ReferenceHandler` dispatches `CallToolRequest` straight to
the plugin's `execute()` method — no custom request handler in this
module.

## Typed definition flow

The metadata travels from attribute to SDK as a typed object, never as an
array:

1. `#[Tool]` is the authoring attribute. Its `get(): ToolDefinition`
   constructs a typed `Drupal\mcp_server\Definition\ToolDefinition` (which
   implements `DerivablePluginDefinitionInterface`). Attribute discovery
   hands that runtime definition to the plugin manager.
2. `ToolPluginManager::getDefinitions()` returns
   `array<string, ToolDefinition>` (one per attribute plus one per
   `withDerivative()` clone from any deriver).
3. `McpServerFactory::registerTools()` reads the typed properties
   (`->label`, `->description`, `->inputSchema`, `->outputSchema`,
   `->readOnly`, `->destructive`, `->idempotent`, `->openWorld`) and calls
   `Mcp\Server\Builder::addTool(...)`. There is no parallel registration
   DTO and no array-keyed indirection.

## Flow

```
Client sends tools/call
  -> SDK Protocol::handleRequest()
    -> dispatches Mcp\Event\RequestEvent
      -> subscribers may throw McpAuthorizationDeniedException to deny
    -> SDK ReferenceHandler matches the registered tool by name
      -> Calls $plugin->execute($arguments, $gateway)
        -> Result returned as JSON-RPC response
```

## Authorization

Authorization runs ahead of dispatch via `Mcp\Event\RequestEvent`.
Subscribers (custom modules, or the OAuth2 companion project) inspect
the request, look up any backing configuration they define, and throw
`McpAuthorizationDeniedException` with an HTTP status hint to deny.
See [../auth/index.md](../auth/index.md) for details.

## Error markers

On auth failure, `McpAuthorizationDeniedException` propagates up to the
controller, which translates it to the appropriate HTTP status code (see
[../auth/error-handling.md](../auth/error-handling.md)).
