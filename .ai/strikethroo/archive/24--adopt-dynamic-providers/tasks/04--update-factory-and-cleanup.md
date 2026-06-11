---
id: 4
group: integration
dependencies:
  - 1
  - 2
  - 3
status: completed
created: 2025-12-01T00:00:00.000Z
skills:
  - php
  - drupal-backend
---
# Update Factory and Remove Obsolete Code

## Objective
Simplify `McpServerFactory` to use dynamic providers and delete obsolete workaround code.

## Skills Required
- PHP 8.3+ with readonly properties and constructor promotion
- Drupal service container and dependency injection
- Understanding of MCP SDK Builder API

## Acceptance Criteria
- [ ] `McpServerFactory` uses `addDynamicToolProvider()` with `AuthorizingToolProvider`
- [ ] `McpServerFactory` uses `addDynamicPromptProvider()` with `DrupalPromptProvider`
- [ ] `McpServerFactory` uses `addDynamicResourceProvider()` with `DrupalResourceProvider`
- [ ] `CustomCallToolHandler` registration removed from factory
- [ ] Dummy tool handler loop removed from factory
- [ ] `PromptConfigLoader` usage removed from factory
- [ ] Resource template closure loop removed from factory
- [ ] `src/Handler/CustomCallToolHandler.php` deleted
- [ ] `src/Capability/Loader/PromptConfigLoader.php` deleted
- [ ] Services file updated to remove obsolete service definitions
- [ ] Unused dependencies removed from factory constructor

## Technical Requirements
- Inject the three dynamic providers via constructor
- Use `$builder->addDynamicToolProvider()`, `addDynamicPromptProvider()`, `addDynamicResourceProvider()`
- Verify no references remain to deleted classes
- Update `mcp_server.services.yml` to wire new providers

## Input Dependencies
- Task 1: `DrupalToolProvider` and `AuthorizingToolProvider`
- Task 2: `DrupalPromptProvider`
- Task 3: `DrupalResourceProvider`

## Output Artifacts
- Updated `src/McpServerFactory.php`
- Updated `mcp_server.services.yml`
- Deleted `src/Handler/CustomCallToolHandler.php`
- Deleted `src/Capability/Loader/PromptConfigLoader.php`

## Implementation Notes
- The factory should become significantly simpler
- Keep `PromptArgumentCompletionProviderManager` if completion providers are still needed
- The `$resourceBridge` dependency can be removed from factory (moved to resource provider)
- Ensure all injected services are available in the container
