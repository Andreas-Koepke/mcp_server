# Tool Authentication

Per-tool OAuth2 policy lives in the `mcp_server_oauth` submodule. Core
`mcp_server` and `mcp_server_tool_bridge` stay OAuth-unaware — the
`McpToolConfig` entity has no first-class `authentication_mode` or
`scopes` fields. Policy is attached via third-party settings when the
OAuth submodule is enabled.

## How tools get authorized

Per-call authorization rides on the SDK's `Mcp\Event\RequestEvent`. The
SDK dispatches it before any handler runs. A subscriber may inspect the
request, locate any backing `McpToolConfig` it needs, and throw
`McpAuthorizationDeniedException($reason, $http_status)` to block
execution.

See [index.md](index.md) for the full event contract.

## The `mcp_server_oauth` policy

When `mcp_server_oauth` is installed, `McpAuthorizeOAuthSubscriber`:

1. Returns early when the request is not a `Mcp\Schema\Request\CallToolRequest`.
2. Locates the matching `mcp_tool_config` entity by tool name. Tools
   without a backing config entity (e.g. static plugins like `echo`)
   short-circuit the check.
3. Reads two third-party settings from the config entity under the
   `mcp_server_oauth` namespace:

   | Key | Type | Meaning |
   |-----|------|---------|
   | `authentication_mode` | string (`disabled` or `required`) | Whether to enforce OAuth2 on this tool |
   | `scopes` | array of strings | Required scope names when mode is `required` |

4. Returns early when `authentication_mode !== 'required'`.
5. Validates the Bearer token via `OAuthScopeValidator`:
   - No token / invalid token → throws
     `McpAuthorizationDeniedException('authentication_required', 401)`.
   - Token present, scopes missing → throws
     `McpAuthorizationDeniedException('insufficient_scope', 403)`.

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

`Mcp\Event\RequestEvent` plus `McpAuthorizationDeniedException` is the
contract for any per-call authorization scheme. Sites that need role
checks, IP allowlists, or custom token schemes write their own
subscriber in a custom module — see the "Writing a custom subscriber"
section of [index.md](index.md).
