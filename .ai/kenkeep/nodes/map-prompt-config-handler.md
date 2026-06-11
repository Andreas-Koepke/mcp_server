---
schema_version: 2
id: map-prompt-config-handler
title: PromptConfigHandler bridges config entities to SDK prompts
kind: map
tags:
  - prompts
  - handler
  - sdk
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  PromptConfigHandler implements PromptHandlerInterface and returns configured
  message templates for each registered prompt.
---
Each prompt is paired with a `PromptConfigHandler` at `src/Capability/Handler/PromptConfigHandler.php`, which implements `Mcp\Server\Handler\PromptHandlerInterface` and returns the configured message templates.

Completion providers for prompt arguments are built via `PromptArgumentCompletionProviderManager` and passed as the third `Builder::add()` argument, keyed by argument machine name.
