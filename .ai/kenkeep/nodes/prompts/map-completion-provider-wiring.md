---
schema_version: 2
id: map-completion-provider-wiring
title: How completion providers reach the SDK at registration
kind: map
tags:
  - prompts
  - completion
  - registration
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  McpPromptConfig stores completion_providers per argument; McpServerFactory
  passes them keyed by arg name to Builder::add().
---
Each argument on an `McpPromptConfig` entity carries a `completion_providers` array whose entries are `{plugin_id, configuration}` pairs. During prompt registration, `McpServerFactory::registerPrompts()` resolves those entries and passes them — keyed by argument machine name — as the third argument to the SDK's `Builder::add()`, which wires them into the SDK's completion system.

This is the only integration point between the project's plugin-based completion providers and the SDK's completion dispatch; the SDK itself does not know about the plugin manager.
