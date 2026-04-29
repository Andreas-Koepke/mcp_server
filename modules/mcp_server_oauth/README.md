# MCP Server OAuth

Opt-in OAuth2 scope-based authorization for MCP Server tools.

This submodule subscribes to the SDK's `Mcp\Event\RequestEvent`. For every
incoming `CallToolRequest` it locates the matching `mcp_tool_config`
entity, reads OAuth policy from its `mcp_server_oauth` third-party
settings, and rejects the call when the caller's access token lacks the
required scopes. It also adds the `oauth2` authentication provider to
the `/_mcp` route and enriches the RFC 9728 Protected Resource Metadata
endpoint with the scopes the server supports.

Core `mcp_server` does not depend on OAuth. Enable this submodule only
if you want OAuth2 gating; disable it to fall back to cookie-auth plus
Drupal permissions.

## Requirements

- `mcp_server` (core) — enabled.
- `simple_oauth` (`drupal/simple_oauth`) and `simple_oauth_21`
  (`e0ipso/simple_oauth_21`) — declared as dependencies; Drupal will
  enable them automatically.
- `mcp_server_tool_bridge` — required for actual scope enforcement,
  because the policy is read from `McpToolConfig` third-party settings.
  The route alter and resource metadata enrichment work without the
  bridge, but no tool will be gated.

## Installation

```bash
composer require drupal/simple_oauth e0ipso/simple_oauth_21
drush pm:enable mcp_server_oauth
```

## Configuration

With `mcp_server_tool_bridge` enabled:

1. Visit `/admin/config/services/mcp-server/tools` and edit a tool.
2. Open the **OAuth2 Authorization** details element.
3. Set **Authentication mode** to **Required**.
4. Pick one or more **Required scopes**. The scope list aggregates every
   scope already registered on other tools; use the text field in your
   OAuth2 Scope config to add new ones if needed.
5. Save. Exporting config now writes a
   `third_party_settings.mcp_server_oauth` block for that tool.

## How it works

- `McpAuthorizeOAuthSubscriber` listens on `Mcp\Event\RequestEvent`. When
  the request is a `CallToolRequest`, it scans enabled `mcp_tool_config`
  entities for one whose ID matches the tool name's derivative segment.
  If `authentication_mode` is `required`, it validates the request's
  Bearer token via `OAuthScopeValidator` and throws
  `McpAuthorizationDeniedException` with HTTP 401
  (`authentication_required`) or 403 (`insufficient_scope`) as
  appropriate. The controller catches the exception and translates it
  into an HTTP error response.
- `RouteSubscriber` appends `'oauth2'` to the `mcp_server.handle`
  route's `_auth` option so the route accepts Bearer tokens in addition
  to cookies.
- `ResourceMetadataSubscriber` and `MetadataCacheSubscriber` enrich the
  `/.well-known/oauth-protected-resource` response with MCP scopes and
  proper cache tags.
- `AuthenticationErrorSubscriber` translates JSON-RPC auth-error
  responses (code `-32001`) into HTTP 401 with a
  `WWW-Authenticate: Bearer realm="mcp_server"` header.

## Disabling

`drush pm:uninstall mcp_server_oauth` leaves existing
`third_party_settings.mcp_server_oauth` entries in your tool-config
YAML but nothing reads them — they are dormant. Re-enabling the module
restores enforcement without reconfiguration.

Disabling the module also removes `'oauth2'` from the `/_mcp` route's
`_auth` option on the next cache rebuild; the route falls back to
`['cookie']` only.

## Custom auth schemes

For API keys, mTLS, or other non-OAuth2 policies, write a subscriber on
`Mcp\Event\RequestEvent` in a custom module and throw
`McpAuthorizationDeniedException` to deny a tool call. See
[../../references/auth/index.md](../../references/auth/index.md) for
the full contract and a minimal example.
