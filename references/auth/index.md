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

### OAuth2 enforcement

Core ships no OAuth-aware subscribers. The `McpAuthorizeCallEvent` extension point is
the only hook OAuth enforcement needs; a dedicated `mcp_server_oauth` submodule will
ship the scope subscriber, scope discovery service, and RFC 9728 metadata publisher.
Until that submodule lands, all per-call authorization is governed solely by Drupal
route permissions plus any custom `McpAuthorizeCallEvent` subscribers a site adds.

## Reference docs

- [tool-authentication.md](tool-authentication.md) -- Per-tool auth modes, scope validation flow, exceptions
- [error-handling.md](error-handling.md) -- How auth failures travel from exception to HTTP 401/403
- [metadata-discovery.md](metadata-discovery.md) -- RFC 9728 scope publication and cache invalidation
