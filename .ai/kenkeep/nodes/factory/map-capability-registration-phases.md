---
type: map
title: Four capability types registered during server build
description: >-
  Build phase registers tools, prompts, resources, and notifications; each uses
  a distinct registration path.
tags:
  - capabilities
  - build
  - tools
  - prompts
  - resources
kk_schema_version: 3
kk_id: map-capability-registration-phases
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
During `McpServerFactory` build, four capability types are registered:

- **Tools** — `registerTools()` walks `ToolPluginManager::getDefinitions()` (typed `ToolDefinition` instances from `Tool::get()` plus `withDerivative()` clones), creates each enabled plugin, skips it when `checkAccess()` denies the current user, validates the wire name, and calls `$builder->addTool(handler: $plugin, …)` using typed properties (`label`, `description`, `inputSchema`, `readOnly`). Plugins implement `RuntimeToolHandlerInterface` so the SDK's `ReferenceHandler` dispatches `CallToolRequest` directly to them.
- **Prompts** — `registerPrompts()` loads enabled `McpPromptConfig` entities and calls `$builder->add($prompt, $handler, $completionProviders)`.
- **Resources** — `registerResources()` and `registerResourceProviders()` walk the resource template provider and resource provider definitions, create each provider, skip it unless `isEnabled()` returns TRUE (a provider turns itself on through `defaultConfiguration()`, as a tool does), and register the templates and resources from its `getResources()`.
- **Notifications** — `NotificationProviderManager` is injected but produces no registrations (phase 1 ships the contract only).
