# Tool Dispatch

How a `tools/call` JSON-RPC request reaches a Drupal tool plugin.

The SDK's native tool dispatch (parameter-name-matching) is bypassed because tools are
defined dynamically via config entities, not static code. Instead,
`CustomCallToolHandler` (`src/Handler/CustomCallToolHandler.php`) implements the SDK's
`RequestHandlerInterface` and intercepts all `tools/call` requests.

## Flow

```
Client sends tools/call
  -> CustomCallToolHandler::handle()
    -> findRegistration() via ToolPluginManager::getRegistrations()
    -> authorize() dispatches McpAuthorizeCallEvent
      -> Subscribers may deny (site-provided or mcp_server_oauth once it lands)
      -> Denial throws McpAuthorizationDeniedException
    -> ToolPluginManager::createInstance($pluginId)
      -> ToolPluginInterface::executeTool() runs the logic
        -> Result returned as JSON-RPC response
```

## Authorization

Before execution, `CustomCallToolHandler` builds an `McpOperationDescriptor` from the
`ToolRegistration` and dispatches `McpAuthorizeCallEvent`. If any subscriber denies the
event, an `McpAuthorizationDeniedException` is thrown with an HTTP status hint. See
[../auth/index.md](../auth/index.md) for details.

## Error markers

On auth failure, `McpAuthorizationDeniedException` propagates up to the controller,
which translates it to the appropriate HTTP status code (see
[../auth/error-handling.md](../auth/error-handling.md)).
