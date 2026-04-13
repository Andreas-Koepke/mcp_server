# OAuth Metadata Discovery

How MCP tool scopes are published via RFC 9728 Protected Resource Metadata.

## Scope aggregation

`OAuthScopeDiscoveryService` (`src/Service/OAuthScopeDiscoveryService.php`) loads all
enabled `McpToolConfig` entities, collects unique scope names, and returns them sorted.

## Metadata endpoint integration

`ResourceMetadataSubscriber` (`src/EventSubscriber/ResourceMetadataSubscriber.php`)
listens to `ResourceMetadataEvents::BUILD` (from `simple_oauth_server_metadata`) and adds
the `scopes_supported` field to the RFC 9728 metadata response.

## Cache invalidation

`MetadataCacheSubscriber` (`src/EventSubscriber/MetadataCacheSubscriber.php`) listens to
`KernelEvents::RESPONSE` (priority 100) and adds the `mcp_server:discovery` cache tag to
metadata endpoint responses, ensuring they're invalidated when tool configs change.
