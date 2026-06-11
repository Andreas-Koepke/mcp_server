---
schema_version: 2
id: map-tool-plugin-interface-and-base
title: ToolPluginInterface and ToolPluginBase contract
kind: map
tags:
  - tools
  - interface
  - base-class
  - sdk
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads
  metadata from the typed pluginDefinition — no parallel DTO.
---
`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`) extends `PluginInspectionInterface` and the SDK's `RuntimeToolHandlerInterface`. It declares `getTitle()`, `getDescription()`, `getDependencies()`, `checkAccess()`, `checkToolAccess()`, `getConfiguration()`, `setConfiguration()`, and `isEnabled()`.

The plugin acts as the SDK's `RuntimeToolHandlerInterface` directly; there is no separate registration DTO. Plugin metadata flows through the typed `ToolDefinition` exposed as `$this->pluginDefinition` in the base class.

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`, implements `ContainerFactoryPluginInterface`, injects `$currentUser`, and provides defaults for access checks, configuration, and form methods. It reads `$this->pluginDefinition->label`, `->description`, and `->module_dependencies` directly.
