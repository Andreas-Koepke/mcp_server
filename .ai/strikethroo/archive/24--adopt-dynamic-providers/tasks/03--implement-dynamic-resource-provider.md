---
id: 3
group: dynamic-providers
dependencies: []
status: completed
created: 2025-12-01T00:00:00.000Z
skills:
  - php
  - drupal-backend
---
# Implement Dynamic Resource Provider

## Objective
Create `DrupalResourceProvider` implementing `DynamicResourceProviderInterface` to replace resource template closures.

## Skills Required
- PHP 8.3+ with readonly properties and constructor promotion
- Drupal service container and dependency injection
- MCP SDK dynamic provider interfaces
- Understanding of MCP resource protocol

## Acceptance Criteria
- [ ] `DrupalResourceProvider` implements `Mcp\Capability\Provider\DynamicResourceProviderInterface`
- [ ] `getResources()` returns `Resource` objects from `McpResourceBridgeService::getEnabledResources()`
- [ ] `supportsResource()` returns true if a plugin can handle the URI
- [ ] `readResource()` returns `ResourceContents` with resource data
- [ ] Access control is enforced via `McpResourceBridgeService::checkResourceAccess()`
- [ ] Class registered as Drupal service

## Technical Requirements
- Implement `Mcp\Capability\Provider\DynamicResourceProviderInterface`
- Transform resource metadata to `Mcp\Schema\Resource` objects (note: these are resource templates, use uri as identifier)
- Return `Mcp\Schema\Content\TextResourceContents` or `BlobResourceContents` from `readResource()`
- Handle MIME types appropriately
- Integrate with `McpResourceBridgeService` for content and access

## Input Dependencies
- `McpResourceBridgeService` - provides resource metadata, content, and access control

## Output Artifacts
- `src/Capability/Provider/DrupalResourceProvider.php`
- Service definition in `mcp_server.services.yml`

## Implementation Notes
- Reference existing resource template closures in `McpServerFactory` for logic patterns
- Resources are templates with URI patterns like `drupal://entity/{entity_type}/{entity_id}`
- The SDK expects `ResourceContents` objects, not raw arrays
- Use `TextResourceContents` with JSON-encoded content for entity data
