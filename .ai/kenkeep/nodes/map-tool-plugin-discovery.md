---
schema_version: 2
id: map-tool-plugin-discovery
title: 'Tool plugin discovery via #[Tool] attribute and ToolPluginManager'
kind: map
tags:
  - tools
  - plugins
  - discovery
  - attributes
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Tool plugins live under Plugin\Tool, discovered by ToolPluginManager via
  #[Tool] attributes; cached as mcp_server_tool_plugins/mcp_server:tools.
---
Tool plugins are discovered from the `Plugin\Tool` namespace using PHP 8 `#[Tool]` attributes. `ToolPluginManager` (`src/Plugin/ToolPluginManager.php`) extends `DefaultPluginManager` with cache backend `mcp_server_tool_plugins` and cache tag `mcp_server:tools`.

Lookup surface: `ToolPluginManager::getDefinitions()` returns `array<string, ToolDefinition>` including derivatives; `ToolPluginManager::createInstance($id)` instantiates a plugin from its typed definition. The legacy `getAllTools()`, `getTool()`, `getRegistrations()`, `parseToolId()`, and `ToolRegistration` DTO no longer exist.
