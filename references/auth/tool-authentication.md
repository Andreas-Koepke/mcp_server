# Tool Authentication

Core `mcp_server` and `mcp_server_tool_bridge` ship no per-tool OAuth2 fields. The
`McpToolConfig` entity in the bridge has no `authentication_mode` or `scopes`
property -- tool-level authentication is deferred to the forthcoming
`mcp_server_oauth` submodule.

## How tools get authorized today

All per-call authorization flows through `McpAuthorizeCallEvent`. `CustomCallToolHandler`
dispatches the event with an `McpOperationDescriptor` (including the backing config
entity, if any) before running the tool. Any subscriber may call `$event->deny()` to
block execution with an HTTP status hint.

Site-specific auth policies (role checks, IP allowlists, custom scope schemes) belong
in a subscriber; they do not require any core or bridge changes.

## Planned OAuth submodule

`mcp_server_oauth` will add:

- A config entity or plugin that binds one or more OAuth2 scopes to an MCP tool.
- A subscriber that reads that binding and denies `McpAuthorizeCallEvent` when the
  bearer token is missing or has insufficient scopes.
- RFC 9728 metadata publication so clients can discover required scopes.

The authorization contract (`McpAuthorizeCallEvent` + `McpAuthorizationDeniedException`)
is stable across that extraction; only the OAuth-specific subscribers and entity types
live in the submodule.
