# Auth Error Handling

How authentication failures become proper HTTP responses.

Auth errors originate as exceptions in `McpBridgeService`, pass through
`CustomCallToolHandler` as JSON-RPC error markers, and are converted to HTTP status codes
by event subscribers.

## Error chain

```
McpBridgeService throws AuthenticationRequiredException
  → CustomCallToolHandler returns JSON-RPC error -32001 with [AUTH_REQUIRED]
    → AuthenticationErrorSubscriber (KernelEvents::RESPONSE, priority 0)
      → Converts to HTTP 401 + WWW-Authenticate header with resource_metadata URL

McpBridgeService throws InsufficientScopeException
  → CustomCallToolHandler returns JSON-RPC error with [INSUFFICIENT_SCOPE]
    → McpServerController inspects response body
      → Converts to HTTP 403 + WWW-Authenticate header with insufficient_scope error
```

## Key classes

- `AuthenticationErrorSubscriber` (`src/EventSubscriber/AuthenticationErrorSubscriber.php`)
- `AuthenticationRequiredException` (`src/Exception/AuthenticationRequiredException.php`)
- `InsufficientScopeException` (`src/Exception/InsufficientScopeException.php`)
