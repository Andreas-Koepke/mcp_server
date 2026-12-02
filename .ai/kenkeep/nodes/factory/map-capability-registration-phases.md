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

- **Tools** — `registerTools()` iterates `exposedTools($server)`, which walks `ToolPluginManager::getDefinitions()` (typed `ToolDefinition` instances from `Tool::get()` plus `withDerivative()` clones), applies the server's allowlist, creates each enabled plugin, validates the wire name, and dedupes — an account-independent inventory that also feeds `drush mcp:tools`. `registerTools()` then skips tools whose `checkAccess()` denies the current user and calls `$builder->addTool(handler: $plugin, …)` using typed properties (`label`, `description`, `inputSchema`, `readOnly`). Plugins implement `RuntimeToolHandlerInterface` so the SDK's `ReferenceHandler` dispatches `CallToolRequest` directly to them.
- **Prompts** — `registerPrompts()` loads enabled `McpPromptConfig` entities and calls `$builder->add($prompt, $handler, $completionProviders)`.
- **Resources** — enabled resource template provider plugins from `mcp_server.resource_template_providers` config; each plugin's `getResources()` is registered via `$builder->addResourceTemplate()`.
- **Notifications** — `NotificationProviderManager` is injected but produces no registrations (phase 1 ships the contract only).
