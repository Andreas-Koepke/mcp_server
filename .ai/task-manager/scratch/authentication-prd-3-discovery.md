# PRD 3: MCP Server OAuth Metadata & Discovery

**Status:** Draft
**Version:** 1.0
**Dependencies:** PRD 1 (Authentication Infrastructure), PRD 2 (OAuth Scope Management)
**Related PRDs:** None (final PRD in series)

## Executive Summary

This PRD completes the OAuth authentication implementation by adding metadata discovery and client-facing documentation. It enables MCP clients to discover authentication requirements, supported scopes, and authorization server endpoints through standard RFC 9728 metadata and extended tool metadata. This PRD focuses on discoverability and client integration.

## Background

### Problem Statement

After implementing PRD 1 (authentication) and PRD 2 (scopes), we have functional authentication and authorization, but clients cannot:
- Discover which scopes are supported by the server
- Learn authentication requirements before making requests
- Programmatically find OAuth endpoints
- Understand per-tool authentication requirements

### Goals

1. Aggregate scopes from all configured tools
2. Extend RFC 9728 Protected Resource Metadata with MCP tool scopes
3. Add authentication metadata to tools/list endpoint
4. Enable client discovery of authentication requirements
5. Provide efficient caching of aggregated metadata

### Non-Goals

- Creating new OAuth endpoints (use existing simple_oauth_server_metadata)
- Modifying Simple OAuth's metadata format
- Client-side OAuth implementation
- Authentication UI/UX improvements

## Dependencies

### Hard Dependencies

**PRD 1 Must Be Completed:**
- McpToolConfig entity exists
- Authentication modes are functional
- Authentication enforcement works

**PRD 2 Must Be Completed:**
- Scopes field on McpToolConfig exists
- Scope validation is functional
- Scopes are stored per tool

**Why:** This PRD aggregates and exposes metadata from PRD 1 and PRD 2. Without those implementations, there is no metadata to discover.

## User Stories

### As an MCP Client Developer

- I want to discover supported scopes via `/.well-known/oauth-protected-resource`
- I want to know which tools require authentication via the tools/list endpoint
- I want to know which scopes are required per tool
- I want to cache discovery metadata for performance

### As a Site Administrator

- I want clients to automatically discover OAuth configuration
- I want minimal manual client configuration
- I want to see which scopes are exposed to clients

### As an End User

- I want my MCP client to automatically request the right scopes during OAuth
- I want to understand which permissions tools need

## Requirements

### Functional Requirements

#### FR-1: Scope Aggregation Service

**Priority:** P0 (Must Have)

Create OAuthScopeDiscoveryService to aggregate scopes:

**Purpose:** Collect all unique scopes from enabled MCP tool configurations

**Method:**
```
getScopesSupported(): array
```

**Logic:**
1. Load all McpToolConfig entities
2. Filter to enabled entities (status === TRUE)
3. Collect scopes from each entity
4. Deduplicate scope IDs
5. Return sorted array of unique scope IDs

**Caching:**
- Cache result with 'mcp_server:discovery' cache tag
- Invalidate when:
  - McpToolConfig entities are created/updated/deleted
  - Cache is manually cleared

**Service Definition:**
```yaml
mcp_server.oauth_scope_discovery:
  class: Drupal\mcp_server\Service\OAuthScopeDiscoveryService
  arguments: ['@entity_type.manager', '@cache.default']
  tags:
    - { name: cache.context }
```

#### FR-2: ResourceMetadata Event Subscriber

**Priority:** P0 (Must Have)

Subscribe to simple_oauth_server_metadata's ResourceMetadataEvents::BUILD:

**Purpose:** Extend `/.well-known/oauth-protected-resource` with MCP tool scopes

**Event:** `ResourceMetadataEvents::BUILD` (from simple_oauth_server_metadata module)

**Implementation:**
```
ResourceMetadataSubscriber::onBuild(ResourceMetadataEvent $event)
  → scopes = scopeDiscovery->getScopesSupported()
  → If scopes not empty:
      event->metadata['scopes_supported'] = scopes
```

**Result:** RFC 9728 metadata includes all MCP tool scopes

**Service Definition:**
```yaml
mcp_server.resource_metadata_subscriber:
  class: Drupal\mcp_server\EventSubscriber\ResourceMetadataSubscriber
  arguments: ['@mcp_server.oauth_scope_discovery']
  tags:
    - { name: event_subscriber }
```

**Behavior:**
- Only add scopes_supported if array is not empty
- Do not modify other metadata fields
- Do not override existing scopes_supported (merge if present)

#### FR-3: Protected Resource Metadata Response

**Priority:** P0 (Must Have)

After implementation, `/.well-known/oauth-protected-resource` should return:

```json
{
  "resource": "https://example.com",
  "authorization_servers": ["https://example.com"],
  "bearer_methods_supported": ["header"],
  "scopes_supported": [
    "content:read",
    "content:write",
    "widget:read",
    "widget:write",
    "widget:delete"
  ],
  "resource_documentation": "https://example.com/admin/config/services/mcp-server"
}
```

**Source of Fields:**
- `resource`, `authorization_servers`, `bearer_methods_supported`: From simple_oauth_server_metadata
- `scopes_supported`: Added by ResourceMetadataSubscriber (this PRD)
- `resource_documentation`: From simple_oauth_server_metadata config

#### FR-4: Tool Metadata Extension

**Priority:** P1 (Should Have)

Extend ToolApiDiscovery to include authentication metadata in tools/list:

**Purpose:** Allow clients to discover per-tool authentication requirements

**Implementation:**
```
For each tool in tools/list:
  Load McpToolConfig for tool_id
  If config exists AND authentication_mode !== 'disabled':
    Add 'authorization' field to tool metadata
```

**Authorization Field Format:**
```json
{
  "name": "widget.create",
  "description": "Create a new widget",
  "inputSchema": {...},
  "authorization": {
    "method": "oauth2",
    "mode": "required",
    "requiredScopes": ["widget:write", "widget:create"]
  }
}
```

**Field Structure:**
- `method`: Always "oauth2"
- `mode`: Value of authentication_mode ("required" or "optional")
- `requiredScopes`: Array of scope IDs from scopes field

**Conditional Inclusion:**
- Only include `authorization` field if authentication_mode is 'required' or 'optional'
- Omit entirely if authentication_mode is 'disabled'
- Omit entirely if no McpToolConfig exists for tool

#### FR-5: Cache Invalidation

**Priority:** P0 (Must Have)

Implement cache invalidation for discovery metadata:

**Cache Tags:**
- `mcp_server:discovery` - Custom tag for MCP discovery cache
- Attached to:
  - OAuthScopeDiscoveryService cached results
  - tools/list response (if authorization metadata included)

**Invalidation Triggers:**
1. McpToolConfig entity create/update/delete
2. Manual cache clear (`drush cache:rebuild`)
3. Module install/uninstall

**Implementation:**
```php
// In McpToolConfig entity
public function postSave(EntityStorageInterface $storage) {
  parent::postSave($storage);
  Cache::invalidateTags(['mcp_server:discovery']);
}

public static function postDelete(EntityStorageInterface $storage, array $entities) {
  parent::postDelete($storage, $entities);
  Cache::invalidateTags(['mcp_server:discovery']);
}
```

#### FR-6: Direct Service Calls (Internal)

**Priority:** P1 (Should Have)

For Drupal-internal communication, use direct service calls instead of HTTP:

**ResourceMetadata Service:**
```php
// Instead of HTTP call to /.well-known/oauth-protected-resource
$metadata = \Drupal::service('simple_oauth_server_metadata.resource_metadata')
  ->getResourceMetadata();
```

**Scope Discovery Service:**
```php
// Direct call within Drupal
$scopes = \Drupal::service('mcp_server.oauth_scope_discovery')
  ->getScopesSupported();
```

**Benefits:**
- No HTTP overhead
- Native PHP arrays/objects
- Same cache benefits
- Type safety

**Use HTTP endpoints for:**
- External MCP clients
- Cross-origin requests
- Debugging/inspection

### Non-Functional Requirements

#### NFR-1: Performance

- Scope aggregation must be cached (< 1ms on cached requests)
- Cache invalidation must be selective (only when tools change)
- tools/list metadata addition must add < 5ms overhead
- Protected resource metadata response must be cached by simple_oauth_server_metadata

#### NFR-2: Caching

- Use Drupal's cache API for all cached data
- Respect cache tags for proper invalidation
- Support cache warming via cron (optional future enhancement)
- No stale metadata served after tool configuration changes

#### NFR-3: Compatibility

- Do not modify simple_oauth_server_metadata's core behavior
- Do not override existing scopes_supported (merge instead)
- Maintain backward compatibility with non-OAuth clients
- Follow RFC 9728 specification exactly

#### NFR-4: Maintainability

- Clear separation of concerns (discovery vs validation)
- Reusable scope aggregation service
- Event-driven metadata contribution
- Well-documented cache strategy

## Technical Architecture

### Components

#### 1. OAuthScopeDiscoveryService

**Purpose:** Aggregate and cache scopes from all tools

**Class:** `Drupal\mcp_server\Service\OAuthScopeDiscoveryService`

**Methods:**
```php
public function getScopesSupported(): array;
public function invalidateDiscoveryCache(): void;
```

**Implementation:**
```php
public function getScopesSupported(): array {
  $cid = 'mcp_server:scopes_supported';

  if ($cached = $this->cache->get($cid)) {
    return $cached->data;
  }

  $scopes = [];
  $configs = $this->entityTypeManager
    ->getStorage('mcp_tool_config')
    ->loadByProperties(['status' => TRUE]);

  foreach ($configs as $config) {
    $tool_scopes = $config->getScopes();
    $scopes = array_merge($scopes, $tool_scopes);
  }

  $scopes = array_unique($scopes);
  sort($scopes);

  $this->cache->set(
    $cid,
    $scopes,
    Cache::PERMANENT,
    ['mcp_server:discovery']
  );

  return $scopes;
}
```

**Dependencies:**
- EntityTypeManager
- Cache backend

#### 2. ResourceMetadataSubscriber

**Purpose:** Add MCP scopes to RFC 9728 metadata

**Class:** `Drupal\mcp_server\EventSubscriber\ResourceMetadataSubscriber`

**Events:**
- `ResourceMetadataEvents::BUILD` (priority: 0)

**Implementation:**
```php
public function onBuild(ResourceMetadataEvent $event): void {
  $scopes = $this->scopeDiscovery->getScopesSupported();

  if (!empty($scopes)) {
    $existing = $event->metadata['scopes_supported'] ?? [];
    $event->metadata['scopes_supported'] = array_unique(
      array_merge($existing, $scopes)
    );
  }
}
```

**Dependencies:**
- OAuthScopeDiscoveryService

#### 3. ToolApiDiscovery Metadata Extension

**Purpose:** Add authorization metadata to tools/list

**Modification to:** `Drupal\mcp_server\ToolApiDiscovery`

**Enhanced Tool Building:**
```php
protected function buildToolMetadata($tool): array {
  $metadata = [
    'name' => $tool->getPluginId(),
    'description' => $tool->getDescription(),
    'inputSchema' => $tool->getInputSchema(),
  ];

  // Load tool configuration
  $config = $this->loadToolConfig($tool->getPluginId());

  if ($config && $config->requiresAuthentication()) {
    $metadata['authorization'] = [
      'method' => 'oauth2',
      'mode' => $config->getAuthenticationMode(),
      'requiredScopes' => $config->getScopes(),
    ];
  }

  return $metadata;
}
```

**Dependencies:**
- Extends existing ToolApiDiscovery
- No new dependencies

#### 4. Cache Invalidation in McpToolConfig

**Purpose:** Invalidate discovery cache on configuration changes

**Entity Hooks:**
```php
public function postSave(EntityStorageInterface $storage) {
  parent::postSave($storage);
  Cache::invalidateTags(['mcp_server:discovery']);
}

public static function postDelete(EntityStorageInterface $storage, array $entities) {
  parent::postDelete($storage, $entities);
  Cache::invalidateTags(['mcp_server:discovery']);
}
```

### Data Flow

#### Scope Discovery Flow

```
1. Client requests /.well-known/oauth-protected-resource
2. simple_oauth_server_metadata's ResourceMetadataController handles request
3. ResourceMetadataService builds base metadata
4. Dispatches ResourceMetadataEvents::BUILD event
5. ResourceMetadataSubscriber receives event
6. Calls OAuthScopeDiscoveryService->getScopesSupported()
7. Check cache for 'mcp_server:scopes_supported'
8. If cached: Return cached scopes
9. If not cached:
     - Load all enabled McpToolConfig entities
     - Extract scopes from each
     - Deduplicate and sort
     - Cache with 'mcp_server:discovery' tag
     - Return scopes
10. Add scopes to event->metadata['scopes_supported']
11. ResourceMetadataService returns final metadata
12. Client receives JSON response with all scopes
```

#### Tool Metadata Discovery Flow

```
1. Client requests /mcp/tools/list
2. ToolApiDiscovery discovers all tools
3. For each tool:
     - Build base metadata (name, description, schema)
     - Load McpToolConfig by tool_id
     - If config exists and requiresAuthentication():
       - Add authorization field with mode and scopes
4. Return tools array with authorization metadata
5. Client parses tools and identifies authentication requirements
```

#### Cache Invalidation Flow

```
1. Administrator updates McpToolConfig via form
2. Entity->postSave() triggered
3. Cache::invalidateTags(['mcp_server:discovery'])
4. Drupal's cache system:
     - Marks all items tagged with 'mcp_server:discovery' as invalid
     - Includes OAuthScopeDiscoveryService cached scopes
     - Includes any cached tools/list responses
5. Next request:
     - Cache miss detected
     - Scope aggregation re-runs
     - Fresh metadata generated
     - New cache entry created
```

## Configuration Schema

No new configuration schema needed. This PRD uses existing schemas from PRD 1 and PRD 2.

## User Interface

No new UI components. This PRD exposes existing configuration via metadata endpoints.

## Testing Requirements

### Unit Tests

**OAuthScopeDiscoveryService:**
- Test getScopesSupported() with no tools returns empty array
- Test getScopesSupported() with one tool returns its scopes
- Test getScopesSupported() with multiple tools merges scopes
- Test getScopesSupported() deduplicates duplicate scopes
- Test getScopesSupported() sorts scopes alphabetically
- Test getScopesSupported() only includes enabled tools
- Test invalidateDiscoveryCache() clears cache

**ResourceMetadataSubscriber:**
- Test onBuild() adds scopes to metadata
- Test onBuild() with no scopes does not add field
- Test onBuild() merges with existing scopes_supported
- Test onBuild() deduplicates merged scopes

### Kernel Tests

**Scope Aggregation:**
- Create multiple McpToolConfig entities with scopes
- Test getScopesSupported() returns all unique scopes
- Test cache is created with correct tags
- Test cache invalidation on entity save
- Test cache invalidation on entity delete
- Test disabled tools are excluded

**Event Subscription:**
- Dispatch ResourceMetadataEvents::BUILD event
- Verify subscriber is called
- Verify scopes are added to metadata
- Verify cache dependencies are correct

### Functional Tests

**Protected Resource Metadata:**
- Request /.well-known/oauth-protected-resource
- Verify scopes_supported field is present
- Verify scopes match configured tool scopes
- Verify response is cached
- Update tool configuration
- Verify metadata reflects changes after cache clear

**Tool Metadata:**
- Request /mcp/tools/list
- Verify tools with authentication_mode='required' have authorization field
- Verify tools with authentication_mode='optional' have authorization field
- Verify tools with authentication_mode='disabled' have no authorization field
- Verify requiredScopes matches tool configuration
- Verify mode matches authentication_mode

**Cache Behavior:**
- Request metadata endpoint (should hit cache)
- Update McpToolConfig entity
- Request metadata endpoint (should regenerate)
- Verify new scopes are reflected
- Verify cache tags are correct

## Dependencies

### Required from PRD 1

- McpToolConfig entity
- authentication_mode field
- getAuthenticationMode() method
- requiresAuthentication() method

### Required from PRD 2

- scopes field on McpToolConfig
- getScopes() method

### Required Modules

- simple_oauth_server_metadata - For RFC 9728 endpoint and events

## Success Metrics

1. Protected resource metadata includes all MCP tool scopes
2. Scope aggregation is cached and performs efficiently
3. Cache invalidates correctly when tools change
4. Tool metadata includes authentication requirements
5. MCP clients can discover authentication requirements
6. No performance degradation on metadata endpoints
7. 100% test coverage for discovery logic


## Risks and Mitigations

### Risk: Performance Impact of Scope Aggregation

**Mitigation:**
- Aggressive caching with cache tags
- Only aggregates on cache miss
- Selective invalidation (only when tools change)

### Risk: Cache Staleness

**Mitigation:**
- Proper cache tag invalidation in entity hooks
- Cache tags correctly configured
- Manual cache clear as fallback

### Risk: Metadata Format Changes

**Mitigation:**
- Follow RFC 9728 specification exactly
- Use event system to extend, not override
- Merge with existing scopes_supported if present

## Out of Scope (Future Enhancements)

The following are intentionally excluded:

### Phase 2 Features

- Scope grouping/categorization
- Scope descriptions in metadata
- Tool-level documentation URLs
- Scope hierarchy/inheritance
- Admin UI for viewing aggregated scopes
- Scope usage analytics
- Dynamic scope registration from plugins
- Scope deprecation warnings

## Glossary

- **Discovery**: Process of learning about server capabilities
- **Metadata**: Information about the server's configuration
- **RFC 9728**: OAuth 2.0 Protected Resource Metadata specification
- **Scope Aggregation**: Collecting scopes from multiple sources
- **Cache Tag**: Drupal cache invalidation identifier

## Appendices

### Appendix A: RFC 9728 Compliance

**Required Fields:**
- `resource` ✓ (from simple_oauth_server_metadata)
- `authorization_servers` ✓ (from simple_oauth_server_metadata)

**Optional Fields:**
- `scopes_supported` ✓ (added by this PRD)
- `bearer_methods_supported` ✓ (from simple_oauth_server_metadata)
- `resource_documentation` ✓ (from simple_oauth_server_metadata config)

### Appendix B: Example Metadata Response

```json
{
  "resource": "https://drupal-site.example.com",
  "authorization_servers": [
    "https://drupal-site.example.com"
  ],
  "bearer_methods_supported": ["header"],
  "scopes_supported": [
    "cache:clear",
    "content:delete",
    "content:publish",
    "content:read",
    "content:write",
    "user:admin",
    "widget:create",
    "widget:delete",
    "widget:read",
    "widget:write"
  ],
  "resource_documentation": "https://drupal-site.example.com/admin/config/services/mcp-server"
}
```

### Appendix C: Example Tool Metadata

**Tool with Required Authentication:**
```json
{
  "name": "user.delete",
  "description": "Delete a user account",
  "inputSchema": {
    "type": "object",
    "properties": {
      "uid": {"type": "integer"}
    }
  },
  "authorization": {
    "method": "oauth2",
    "mode": "required",
    "requiredScopes": ["user:admin", "user:delete"]
  }
}
```

**Tool with Optional Authentication:**
```json
{
  "name": "content.list",
  "description": "List content items",
  "inputSchema": {...},
  "authorization": {
    "method": "oauth2",
    "mode": "optional",
    "requiredScopes": ["content:read"]
  }
}
```

**Tool with Disabled Authentication:**
```json
{
  "name": "server.ping",
  "description": "Health check endpoint",
  "inputSchema": {}
  // No authorization field
}
```

### Appendix D: Implementation Checklist

- [ ] Create OAuthScopeDiscoveryService
- [ ] Implement getScopesSupported() with caching
- [ ] Create ResourceMetadataSubscriber
- [ ] Subscribe to ResourceMetadataEvents::BUILD
- [ ] Add scopes to metadata in event handler
- [ ] Extend ToolApiDiscovery with authorization metadata
- [ ] Add cache invalidation to McpToolConfig entity hooks
- [ ] Write unit tests for scope aggregation
- [ ] Write kernel tests for event subscription
- [ ] Write functional tests for metadata endpoints
- [ ] Test cache invalidation scenarios
- [ ] Verify RFC 9728 compliance
- [ ] Update module dependencies (if needed)
- [ ] Clear cache and verify functionality

### Appendix E: Direct Service Call Examples

**Get Protected Resource Metadata (Internal):**
```php
// Instead of HTTP GET /.well-known/oauth-protected-resource
$metadata_service = \Drupal::service('simple_oauth_server_metadata.resource_metadata');
$metadata = $metadata_service->getResourceMetadata();
// Returns: array with resource, authorization_servers, scopes_supported, etc.
```

**Get Supported Scopes (Internal):**
```php
// Direct call within Drupal
$scope_discovery = \Drupal::service('mcp_server.oauth_scope_discovery');
$scopes = $scope_discovery->getScopesSupported();
// Returns: ['content:read', 'content:write', 'widget:delete', ...]
```

**Get Authorization Server Metadata (Internal):**
```php
// Instead of HTTP GET /.well-known/oauth-authorization-server
$server_metadata = \Drupal::service('simple_oauth_server_metadata.server_metadata');
$metadata = $server_metadata->getServerMetadata();
// Returns: array with issuer, authorization_endpoint, token_endpoint, etc.
```
