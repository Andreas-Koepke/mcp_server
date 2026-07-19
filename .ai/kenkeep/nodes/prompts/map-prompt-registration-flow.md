---
type: map
title: Prompt registration via McpServerFactory
description: >-
  McpServerFactory::registerPrompts() loads enabled McpPromptConfig entities and
  registers each through the SDK Builder::add() API.
tags:
  - prompts
  - sdk
  - registration
  - factory
kk_schema_version: 3
kk_id: map-prompt-registration-flow
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory::registerPrompts()` in `src/McpServerFactory.php` queries `EntityTypeManagerInterface` for enabled `McpPromptConfig` entities and registers each via the SDK builder's explicit element API: `Builder::add($prompt, $handler, $completionProviders)`.

This is the bridge point between Drupal config entities and the MCP SDK's prompt subsystem.
