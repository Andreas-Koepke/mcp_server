---
type: map
title: 'Tool registration flow: McpServerFactory::registerTools()'
description: >-
  How the factory walks typed ToolDefinitions and registers each plugin as the
  SDK's RuntimeToolHandlerInterface.
tags:
  - tools
  - registration
  - mcp-server-factory
  - wiring
kk_schema_version: 3
kk_id: map-tool-registration-flow
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory::registerTools()` is the only consumer that iterates the typed tool definitions and wires them into the SDK builder. The flow:

1. Iterate `$toolPluginManager->getDefinitions()`.
2. `createInstance($plugin_id)` — the plugin itself acts as the SDK's `RuntimeToolHandlerInterface`.
3. Skip if `$plugin->isEnabled()` is FALSE.
4. Read the wire name from `$definition->publishedName`. `ToolPluginManager::alterDefinitions()` dispatched `ToolBuildEvent` for each definition at discovery, refused invalid or taken names, and stored the name on the definition, so it is cached with the definitions: the plugin ID, unless a subscriber renamed the tool.
5. Validate the wire name against the MCP `NameValidator` regex `^[a-zA-Z0-9_.\-]{1,64}$`; mismatches are skipped with a warning.
6. Deduplicate by name — first wins, collisions logged as warnings.
7. Build `Mcp\Schema\ToolAnnotations` from the typed annotation flags (`readOnly`, `destructive`, `idempotent`, `openWorld`).
8. Call `$builder->addTool(handler: $plugin, name: …, title: …, description: …, inputSchema: …, outputSchema: …, annotations: …)` reading every value off the typed `ToolDefinition`.

There is no parallel `ToolRegistration` DTO and no `getRegistration()` indirection — the plugin is the handler, the typed definition is the metadata.
