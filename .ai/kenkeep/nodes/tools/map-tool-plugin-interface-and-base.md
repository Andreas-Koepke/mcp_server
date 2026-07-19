---
type: map
title: ToolPluginInterface and ToolPluginBase contract
description: >-
  ToolPluginInterface extends RuntimeToolHandlerInterface; ToolPluginBase reads
  metadata from the typed pluginDefinition — no parallel DTO.
tags:
  - tools
  - interface
  - base-class
  - sdk
kk_schema_version: 3
kk_id: map-tool-plugin-interface-and-base
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`) extends `PluginInspectionInterface` and the SDK's `RuntimeToolHandlerInterface`. It declares `getTitle()`, `getDescription()`, `getDependencies()`, `checkAccess()`, `checkToolAccess()`, `getConfiguration()`, `setConfiguration()`, and `isEnabled()`.

The plugin acts as the SDK's `RuntimeToolHandlerInterface` directly; there is no separate registration DTO. Plugin metadata flows through the typed `ToolDefinition` exposed as `$this->pluginDefinition` in the base class.

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`, implements `ContainerFactoryPluginInterface`, injects `$currentUser`, and provides defaults for access checks, configuration, and form methods. It reads `$this->pluginDefinition->label`, `->description`, and `->module_dependencies` directly.
