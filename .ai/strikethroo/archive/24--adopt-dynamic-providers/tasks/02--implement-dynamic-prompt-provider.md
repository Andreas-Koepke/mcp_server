---
id: 2
group: dynamic-providers
dependencies: []
status: completed
created: 2025-12-01T00:00:00.000Z
skills:
  - php
  - drupal-backend
---
# Implement Dynamic Prompt Provider

## Objective
Create `DrupalPromptProvider` implementing `DynamicPromptProviderInterface` to replace `PromptConfigLoader`.

## Skills Required
- PHP 8.3+ with readonly properties and constructor promotion
- Drupal service container and dependency injection
- MCP SDK dynamic provider interfaces
- Understanding of MCP prompt protocol

## Acceptance Criteria
- [ ] `DrupalPromptProvider` implements `Mcp\Capability\Provider\DynamicPromptProviderInterface`
- [ ] `getPrompts()` returns `Prompt` objects from `McpBridgeService::getEnabledPrompts()`
- [ ] `supportsPrompt()` returns true for enabled prompts
- [ ] `getPrompt()` renders prompt messages with argument interpolation
- [ ] `PromptArgument` objects include name, description, and required flag
- [ ] Class registered as Drupal service

## Technical Requirements
- Implement `Mcp\Capability\Provider\DynamicPromptProviderInterface`
- Transform prompt config arrays to `Mcp\Schema\Prompt` objects
- Create `Mcp\Schema\PromptArgument` for each argument definition
- Return `Mcp\Schema\Content\PromptMessage` from `getPrompt()`
- Handle argument interpolation in message content
- Permission check: require `access mcp server prompts` permission

## Input Dependencies
- `McpBridgeService` - provides prompt metadata via `getEnabledPrompts()` and `getMcpPrompt()`

## Output Artifacts
- `src/Capability/Provider/DrupalPromptProvider.php`
- Service definition in `mcp_server.services.yml`

## Implementation Notes
- Reference existing `PromptConfigLoader` for transformation logic
- Messages in config have `role` and `content` fields
- Use `TextContent` for message content
- The SDK handles `PromptMessage` formatting
- Completion providers will be addressed separately (out of scope for this task)
