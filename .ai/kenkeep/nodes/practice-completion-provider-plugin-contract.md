---
schema_version: 2
id: practice-completion-provider-plugin-contract
title: Completion provider plugins for prompt arguments
kind: practice
tags:
  - prompts
  - completion
  - plugins
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  PromptArgumentCompletionProvider plugins implement getCompletions() and are
  configurable; core ships none.
---
Completion providers are discovered via the `#[PromptArgumentCompletionProvider]` attribute and managed by `PromptArgumentCompletionProviderManager` (`src/Plugin/PromptArgumentCompletionProviderManager.php`). Each plugin implements `PromptArgumentCompletionProviderInterface::getCompletions(string $current_value, array $configuration): array` and also extends `ConfigurableInterface` and `PluginFormInterface` so its configuration can be edited in the prompt admin form.

Core mcp_server ships no completion providers. Ready-made ones (static-list, entity-query) live in the examples companion project; custom modules add their own by declaring a plugin with the attribute.
