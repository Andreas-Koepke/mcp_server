---
schema_version: 2
id: map-capability-registration-phases
title: Four capability types registered during server build
kind: map
tags:
  - capabilities
  - build
  - tools
  - prompts
  - resources
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Build phase registers tools, prompts, resources, and notifications; each uses
  a distinct registration path.
---
During `McpServerFactory` build, four capability types are registered:

- **Tools** — `registerTools()` walks `ToolPluginManager::getDefinitions()` (typed `ToolDefinition` instances from `Tool::get()` plus `withDerivative()` clones), creates each enabled plugin, validates the wire name, and calls `$builder->addTool(handler: $plugin, …)` using typed properties (`label`, `description`, `inputSchema`, `readOnly`). Plugins implement `RuntimeToolHandlerInterface` so the SDK's `ReferenceHandler` dispatches `CallToolRequest` directly to them.
- **Prompts** — `registerPrompts()` loads enabled `McpPromptConfig` entities and calls `$builder->add($prompt, $handler, $completionProviders)`.
- **Resources** — enabled resource template provider plugins from `mcp_server.resource_template_providers` config; each plugin's `getResources()` is registered via `$builder->addResourceTemplate()`.
- **Notifications** — `NotificationProviderManager` is injected but produces no registrations (phase 1 ships the contract only).
