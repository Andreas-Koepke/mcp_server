---
schema_version: 2
id: practice-use-typed-tooldefinition-not-dto
title: 'Use the typed ToolDefinition, not a parallel registration DTO'
kind: practice
tags:
  - tools
  - convention
  - definition
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not
  reintroduce ToolRegistration or parseToolId helpers.
---
The encoded plugin ID is the sole wire identifier and the typed `ToolDefinition` is the sole metadata carrier. Do not reintroduce a separate registration DTO or parallel metadata object — `ToolPluginBase` reads `$this->pluginDefinition->label`, `->description`, and `->module_dependencies` directly.

The removed surface (`getAllTools()`, `getTool()`, `getRegistrations()`, `parseToolId()`, `ToolRegistration`) is intentionally gone; new code should rely on `ToolPluginManager::getDefinitions()` / `createInstance()` and the typed definition.
