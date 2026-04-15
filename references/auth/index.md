# Authentication & Authorization

How operations are authorized and how OAuth2 protects MCP tools.

## Event-based authorization

All per-call authorization flows through a single extension point: the
`McpAuthorizeCallEvent`. Before executing any tool, `CustomCallToolHandler` dispatches
this event. Subscribers inspect the operation and may deny it.

### Key classes

| Class | Location | Purpose |
|-------|----------|---------|
| `McpAuthorizeCallEvent` | `src/Event/` | Symfony event carrying operation + account |
| `McpOperationDescriptor` | `src/Event/` | Read-only DTO with operation metadata |
| `McpAuthorizationDeniedException` | `src/Exception/` | Exception with HTTP status hint |

### Event dispatch flow

```
CustomCallToolHandler::authorize()
  -> Builds McpOperationDescriptor from ToolRegistration
  -> Dispatches McpAuthorizeCallEvent (event name: mcp_server.authorize_call)
  -> If event->isDenied(): throws McpAuthorizationDeniedException
```

### McpOperationDescriptor fields

| Field | Type | Description |
|-------|------|-------------|
| `type` | `string` | Operation type (`tool`, `resource`, `prompt`) |
| `name` | `string` | The MCP-visible operation name |
| `pluginId` | `string` | The owning plugin ID |
| `configEntity` | `?ConfigEntityInterface` | Optional backing config entity |

### Writing a subscriber

Subscribers listen for `McpAuthorizeCallEvent::EVENT_NAME` and call `$event->deny()`
to block execution. Denial is immutable -- once denied, subsequent calls are no-ops.
There is no "allow" API; the default state is allowed.

### Temporary subscriber: OAuthScopeEnforcementSubscriber

`OAuthScopeEnforcementSubscriber` (`src/EventSubscriber/`) is an `@internal` subscriber
that enforces OAuth scope requirements on tool calls. It reads the `authentication_mode`
and `scopes` from the tool's `McpToolConfig` entity and validates bearer tokens via
`OAuthScopeValidator`.

Service ID: `mcp_server.authorize.oauth_scope_subscriber`.

> **Phase 4 note:** This subscriber will move to the `mcp_server_oauth` sub-module
> once the OAuth concerns are fully extracted.

## Reference docs

- [tool-authentication.md](tool-authentication.md) -- Per-tool auth modes, scope validation flow, exceptions
- [error-handling.md](error-handling.md) -- How auth failures travel from exception to HTTP 401/403
- [metadata-discovery.md](metadata-discovery.md) -- RFC 9728 scope publication and cache invalidation
