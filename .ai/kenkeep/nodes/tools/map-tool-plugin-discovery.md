---
type: map
title: 'Tool plugin discovery via #[Tool] attribute and ToolPluginManager'
description: >-
  Tool plugins live under Plugin\mcp_server\Tool, discovered by ToolPluginManager via
  #[Tool] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
tags:
  - tools
  - plugins
  - discovery
  - attributes
kk_schema_version: 3
kk_id: map-tool-plugin-discovery
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Tool plugins are discovered from the `Plugin\mcp_server\Tool` namespace using PHP 8 `#[Tool]` attributes. `ToolPluginManager` (`src/Plugin/ToolPluginManager.php`) extends `DefaultPluginManager` with cache backend `mcp_server_tool_plugins` and cache tag `mcp_server:tools`.

Lookup surface: `ToolPluginManager::getDefinitions()` returns `array<string, ToolDefinition>` including derivatives; `ToolPluginManager::createInstance($id)` instantiates a plugin from its typed definition. The legacy `getAllTools()`, `getTool()`, `getRegistrations()`, `parseToolId()`, and `ToolRegistration` DTO no longer exist.
