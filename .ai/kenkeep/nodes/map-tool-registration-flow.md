---
schema_version: 2
id: map-tool-registration-flow
title: 'Tool registration flow: McpServerFactory::registerTools()'
kind: map
tags:
  - tools
  - registration
  - mcp-server-factory
  - wiring
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  How the factory walks typed ToolDefinitions and registers each plugin as the
  SDK's RuntimeToolHandlerInterface.
---
`McpServerFactory::registerTools()` is the only consumer that iterates the typed tool definitions and wires them into the SDK builder. The flow:

1. Iterate `$toolPluginManager->getDefinitions()`.
2. `createInstance($plugin_id)` — the plugin itself acts as the SDK's `RuntimeToolHandlerInterface`.
3. Skip if `$plugin->isEnabled()` is FALSE.
4. Validate the wire name against the MCP `NameValidator` regex `^[a-zA-Z0-9_.\-]{1,64}$`; mismatches are skipped with a warning.
5. Deduplicate by name — first wins, collisions logged as warnings.
6. Build `Mcp\Schema\ToolAnnotations` from the typed annotation flags (`readOnly`, `destructive`, `idempotent`, `openWorld`).
7. Call `$builder->addTool(handler: $plugin, name: …, title: …, description: …, inputSchema: …, outputSchema: …, annotations: …)` reading every value off the typed `ToolDefinition`.

There is no parallel `ToolRegistration` DTO and no `getRegistration()` indirection — the plugin is the handler, the typed definition is the metadata.
