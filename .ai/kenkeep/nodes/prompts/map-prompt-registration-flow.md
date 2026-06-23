---
schema_version: 2
id: map-prompt-registration-flow
title: Prompt registration via McpServerFactory
kind: map
tags:
  - prompts
  - sdk
  - registration
  - factory
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and
  registers each through the SDK Builder::add() API.
---
`McpServerFactory::registerPrompts()` in `src/McpServerFactory.php` queries `EntityTypeManagerInterface` for enabled `McpPromptConfig` entities and registers each via the SDK builder's explicit element API: `Builder::add($prompt, $handler, $completionProviders)`.

This is the bridge point between Drupal config entities and the MCP SDK's prompt subsystem.
