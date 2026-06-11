---
id: 1
group: dynamic-providers
dependencies: []
status: completed
created: 2025-12-01T00:00:00.000Z
skills:
  - php
  - drupal-backend
---
# Implement Dynamic Tool Provider with Authorization Decorator

## Objective
Create `DrupalToolProvider` implementing `DynamicToolProviderInterface` and `AuthorizingToolProvider` decorator for authentication/authorization.

## Skills Required
- PHP 8.3+ with readonly properties and constructor promotion
- Drupal service container and dependency injection
- Decorator pattern implementation
- MCP SDK dynamic provider interfaces

## Acceptance Criteria
- [ ] `DrupalToolProvider` implements `Mcp\Capability\Provider\DynamicToolProviderInterface`
- [ ] `getTools()` returns `Tool` objects from `McpBridgeService::getEnabledTools()`
- [ ] `supportsTool()` delegates to `McpBridgeService::isToolEnabled()`
- [ ] `executeTool()` executes tools via bridge service
- [ ] `AuthorizingToolProvider` decorator wraps `DynamicToolProviderInterface`
- [ ] Decorator checks authentication mode and OAuth scopes
- [ ] Decorator throws `AuthenticationRequiredException` or `InsufficientScopeException` on auth failures
- [ ] Both classes registered as Drupal services

## Technical Requirements
- Implement `Mcp\Capability\Provider\DynamicToolProviderInterface`
- Transform tool metadata arrays to `Mcp\Schema\Tool` objects with proper `inputSchema`
- Decorator must load `McpToolConfig` entities to check auth requirements
- Use `OAuthScopeValidator` for scope validation
- Handle `ClientGateway` parameter for sampling support

## Input Dependencies
- `McpBridgeService` - provides tool metadata and execution
- `OAuthScopeValidator` - validates OAuth scopes
- Entity storage for `mcp_tool_config`

## Output Artifacts
- `src/Capability/Provider/DrupalToolProvider.php`
- `src/Capability/Provider/AuthorizingToolProvider.php`
- Service definitions in `mcp_server.services.yml`

## Implementation Notes
- Reference existing `CustomCallToolHandler` for auth logic patterns
- The SDK's `CallToolHandler` catches `\Throwable`, so custom exceptions will be handled
- Use constructor property promotion with `readonly`
- Follow existing code style (strict types, final classes)
