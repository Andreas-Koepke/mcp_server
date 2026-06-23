---
schema_version: 2
id: map-factory-plugin-manager-dependencies
title: McpServerFactory injects plugin managers directly
kind: map
tags:
  - factory
  - plugin-managers
  - di
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  The factory depends on plugin managers without intermediate bridge services,
  plus EntityTypeManager for prompt entities.
---
`McpServerFactory` is wired directly with plugin managers — there are no intermediate bridge services between them.

Dependencies:
- `ToolPluginManager` — tool registration and plugin instantiation
- `ResourceTemplateProviderManager` — resource template provider discovery
- `PromptArgumentCompletionProviderManager` — prompt argument autocompletion
- `NotificationProviderManager` — notification plugin iteration (phase 1: empty)
- `EntityTypeManagerInterface` — loading `McpPromptConfig` entities
