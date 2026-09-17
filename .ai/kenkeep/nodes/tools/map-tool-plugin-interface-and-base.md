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
`ToolPluginInterface` (`src/Plugin/ToolPluginInterface.php`) extends `PluginInspectionInterface` and the SDK's `RuntimeToolHandlerInterface`. It declares `getTitle()`, `getDescription()`, `getDependencies()`, `checkAccess()`, `getConfiguration()`, `setConfiguration()`, and `isEnabled()`.

`checkAccess(AccountInterface $account)` is evaluated by `McpServerFactory::registerTools()` against the account proxy when the server is built, which is once per HTTP request and once per STDIO run; the `drush mcp:tools` listing is an account-independent inventory and does not evaluate it. A denied tool is never registered, so it is absent from `tools/list` and `tools/call` reports it as not found. The base class allows everyone; override it to gate a tool on a permission. `tests/src/Kernel/Plugin/ToolAccessTest.php` covers both outcomes through a scripted client session.

The plugin acts as the SDK's `RuntimeToolHandlerInterface` directly; there is no separate registration DTO. Plugin metadata flows through the typed `ToolDefinition` exposed as `$this->pluginDefinition` in the base class.

`ToolPluginBase` (`src/Plugin/ToolPluginBase.php`) extends `PluginBase`, implements `ContainerFactoryPluginInterface`, injects `$currentUser`, and provides defaults for access checks, configuration, and form methods. It reads `$this->pluginDefinition->label`, `->description`, and `->module_dependencies` directly.
