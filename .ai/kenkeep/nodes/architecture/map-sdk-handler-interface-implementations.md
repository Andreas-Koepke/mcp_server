---
type: map
title: SDK handler interfaces and their module implementations
description: >-
  Each mcp/sdk handler interface has one bridge class in this module that adapts
  Drupal plugins/config to SDK dispatch.
tags:
  - sdk
  - handlers
  - architecture
  - bridge
kk_schema_version: 3
kk_id: map-sdk-handler-interface-implementations
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The module implements each of the SDK's handler contracts with a dedicated bridge class:

- `Mcp\Server\Handler\ToolHandlerInterface` is satisfied by `ToolPluginInterface` (every tool plugin is itself a handler).
- `Mcp\Server\Handler\ResourceHandlerInterface` is satisfied by `ResourceProviderHandler`.
- `Mcp\Server\Handler\ResourceTemplateHandlerInterface` is satisfied by `ResourceTemplateProviderHandler`.
- `Mcp\Server\Handler\PromptHandlerInterface` is satisfied by `PromptConfigHandler`.

These are wired by `McpServerFactory` using `Mcp\Server\Builder::add()`, which pairs each definition with its handler. Session persistence goes through `SharedTempStoreSessionStore` (implementing `SessionStoreInterface`).
