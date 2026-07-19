---
type: map
title: '#[Tool] attribute and runtime ToolDefinition split'
description: >-
  #[Tool] is a pure authoring surface; its get() builds a final ToolDefinition
  (DerivablePluginDefinitionInterface) the manager returns.
tags:
  - tools
  - attribute
  - definition
  - derivatives
kk_schema_version: 3
kk_id: map-tool-attribute-and-tooldefinition
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
The `#[Tool]` attribute extends `Drupal\Component\Plugin\Attribute\Plugin` and is a pure authoring surface. Its `get(): ToolDefinition` method constructs a runtime `Drupal\mcp_server\Definition\ToolDefinition` — `final`, extends `PluginDefinition`, implements `DerivablePluginDefinitionInterface`.

When the attribute declares a `deriver`, Drupal's `DerivativeDiscoveryDecorator` finds it through `ToolDefinition::getDeriver()` and emits derivative typed definitions produced by `withDerivative()`. This split mirrors the `#[EntityType]` pattern in Drupal core (attribute and runtime definition object are distinct).

`#[Tool]` accepts: `id`, `label`, `description`, `module_dependencies`, `deriver`, `inputSchema`, `outputSchema`, plus annotation flags `readOnly`, `destructive`, `idempotent`, `openWorld`. The schema and annotation properties propagate directly to the MCP `tools/list` wire response via `McpServerFactory::registerTools()`.
