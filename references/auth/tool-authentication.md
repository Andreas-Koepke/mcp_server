# Tool Authentication

Per-tool OAuth2 policy lives in the `mcp_server_oauth` submodule. Core
`mcp_server` and `mcp_server_tool_bridge` stay OAuth-unaware — the
`McpToolConfig` entity has no first-class `authentication_mode` or
`scopes` fields. Policy is attached via third-party settings when the
OAuth submodule is enabled.

## How tools get authorized

All per-call authorization flows through `McpAuthorizeCallEvent`.
`CustomCallToolHandler` dispatches the event with an
`McpOperationDescriptor` (including the backing `McpToolConfig`, if any)
before running the tool. Any subscriber may call `$event->deny($reason,
$http_status)` to block execution.

See [index.md](index.md) for the full event contract.

## The `mcp_server_oauth` policy

When `mcp_server_oauth` is installed, `McpAuthorizeOAuthSubscriber`:

1. Skips operations with no `configEntity` on the descriptor.
2. Reads two third-party settings from the config entity under the
   `mcp_server_oauth` namespace:

   | Key | Type | Meaning |
   |-----|------|---------|
   | `authentication_mode` | string (`disabled` or `required`) | Whether to enforce OAuth2 on this tool |
   | `scopes` | array of strings | Required scope names when mode is `required` |

3. Returns early when `authentication_mode !== 'required'`.
4. Validates the Bearer token via `OAuthScopeValidator`:
   - No token / invalid token → `$event->deny('authentication_required', 401)`.
   - Token present, scopes missing → `$event->deny('insufficient_scope', 403)`.

Third-party settings round-trip with `drush config:export`/`:import` as
usual. When the OAuth submodule is uninstalled the keys remain in config
YAML but nothing reads them, so disabling OAuth instantly relaxes
enforcement without data loss.

## Admin form surface

`mcp_server_oauth.module` adds a form alter to the tool-config add/edit
forms exposed by `mcp_server_tool_bridge`. An "OAuth2 Authorization"
details element presents the two settings:

- **Authentication mode** — select with `Disabled` and `Required`.
- **Required scopes** — multi-select, populated by
  `OAuthScopeDiscoveryService::getScopesSupported()` (aggregated across
  all enabled tool configs). Visible only when mode is `Required`.

If the `mcp_server_tool_bridge` entity class is not loaded (e.g., the
bridge submodule is absent), the form alter is a no-op, so the OAuth
submodule stays safe to enable on its own.

## Config schema

`modules/mcp_server_oauth/config/schema/mcp_server_oauth.schema.yml`
defines the third-party key at
`mcp_server_tool_bridge.mcp_tool_config.*.third_party.mcp_server_oauth`,
validating `authentication_mode` (string) and `scopes` (sequence of
strings).

## Alternatives to OAuth2

The event contract (`McpAuthorizeCallEvent` +
`McpAuthorizationDeniedException`) is stable and does not depend on
OAuth2. Sites that need role checks, IP allowlists, or custom token
schemes write their own subscriber in a custom module — see the
"Writing a custom subscriber" section of [index.md](index.md).
