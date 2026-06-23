---
schema_version: 2
id: map-tool-authoring-surface
title: Core MCP tool authoring surface
kind: map
tags:
  - tools
  - plugins
  - authoring
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Tools are plugins under src/Plugin/Tool/ extending ToolPluginBase with the
  #[Tool] attribute; discovered automatically on cache rebuild.
---
Core MCP tools are Drupal plugins. The authoring surface is:

- Place the class under `src/Plugin/Tool/` in your module.
- Extend `Drupal\mcp_server\Plugin\ToolPluginBase`.
- Carry the `#[Drupal\mcp_server\Attribute\Tool]` attribute (id, label, description, inputSchema).
- Implement `execute(array $arguments, ClientGateway $gateway): mixed`.

No configuration entity or admin step is required — discovery happens via the plugin manager on cache rebuild, after which the tool is available via `tools/list` and `tools/call`. The full contract lives in `references/tools/index.md`.
