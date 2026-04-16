# OAuth Metadata Discovery

RFC 9728 Protected Resource Metadata publication lives in the forthcoming
`mcp_server_oauth` submodule. Core no longer ships the scope discovery service or the
metadata response subscriber that used to aggregate scopes from `McpToolConfig`.

When the OAuth submodule lands, this document will describe:

- How the submodule aggregates scopes from its own tool-scope config store.
- How it hooks into `ResourceMetadataEvents::BUILD` from `simple_oauth_server_metadata`.
- How it tags metadata responses so they invalidate on tool/scope changes.

Until then, sites that need `scopes_supported` must publish it through their own
`simple_oauth_server_metadata` subscriber.
