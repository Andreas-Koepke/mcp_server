# OAuth Metadata Discovery

RFC 9728 Protected Resource Metadata publication lives in the
`mcp_server_oauth` submodule. When enabled alongside
`simple_oauth_21`, MCP scope metadata is merged into the
`/.well-known/oauth-protected-resource` response automatically.

## What the submodule publishes

- **`scopes_supported`**: aggregated union of every enabled
  `McpToolConfig`'s `mcp_server_oauth.scopes` third-party setting,
  deduplicated and sorted. Computed by
  `OAuthScopeDiscoveryService::getScopesSupported()`.
- **Cache tags**: `MetadataCacheSubscriber` attaches the MCP tool-config
  list cache tag so the metadata response invalidates when any tool's
  scope list changes.

## How it hooks in

`ResourceMetadataSubscriber` subscribes to
`ResourceMetadataEvents::BUILD` from `simple_oauth_21` (or the equivalent
Protected Resource Metadata event its version exposes) and enriches the
response in place. It doesn't alter the endpoint URL or other
`simple_oauth`-provided fields.

## Without the submodule

`simple_oauth_21` continues to serve the base RFC 9728 document with no
MCP-specific enrichment. Sites that want `scopes_supported` populated
without enabling `mcp_server_oauth` must ship their own subscriber on
`ResourceMetadataEvents::BUILD`.
