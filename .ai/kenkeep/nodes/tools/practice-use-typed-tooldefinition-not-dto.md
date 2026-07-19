---
type: practice
title: 'Use the typed ToolDefinition, not a parallel registration DTO'
description: >-
  Plugin metadata flows through $this->pluginDefinition (ToolDefinition); do not
  reintroduce ToolRegistration or parseToolId helpers.
tags:
  - tools
  - convention
  - definition
kk_schema_version: 3
kk_id: practice-use-typed-tooldefinition-not-dto
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The encoded plugin ID is the sole wire identifier and the typed `ToolDefinition` is the sole metadata carrier. Do not reintroduce a separate registration DTO or parallel metadata object — `ToolPluginBase` reads `$this->pluginDefinition->label`, `->description`, and `->module_dependencies` directly.

The removed surface (`getAllTools()`, `getTool()`, `getRegistrations()`, `parseToolId()`, `ToolRegistration`) is intentionally gone; new code should rely on `ToolPluginManager::getDefinitions()` / `createInstance()` and the typed definition.
