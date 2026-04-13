# Tool Dispatch

How a `tools/call` JSON-RPC request reaches a Drupal tool plugin.

The SDK's native tool dispatch (parameter-name-matching) is bypassed because tools are
defined dynamically via config entities, not static code. Instead,
`CustomCallToolHandler` (`src/Handler/CustomCallToolHandler.php`) implements the SDK's
`RequestHandlerInterface` and intercepts all `tools/call` requests.

## Flow

```
Client sends tools/call
  → CustomCallToolHandler::handle()
    → McpBridgeService::executeMcpTool($toolName, $arguments)
      → Validates OAuth scopes (if authentication_mode requires it)
      → ToolPluginManager resolves the plugin by tool_id
        → ToolPluginInterface::executeTool() runs the logic
          → Result returned as JSON-RPC response
```

## Error markers

On auth failure, the handler catches exceptions and embeds markers in the JSON-RPC error:
- `AuthenticationRequiredException` → error code -32001, `[AUTH_REQUIRED]`
- `InsufficientScopeException` → `[INSUFFICIENT_SCOPE]`

These are later converted to HTTP status codes by event subscribers (see
[../auth/error-handling.md](../auth/error-handling.md)).
