---
type: map
title: McpServerFactory injects plugin managers directly
description: >-
  The factory depends on plugin managers without intermediate bridge services,
  plus EntityTypeManager for prompt entities.
tags:
  - factory
  - plugin-managers
  - di
kk_schema_version: 3
kk_id: map-factory-plugin-manager-dependencies
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory` is wired directly with plugin managers — there are no intermediate bridge services between them.

Dependencies:
- `ToolPluginManager` — tool registration and plugin instantiation
- `ResourceProviderManager` — concrete resource provider discovery
- `ResourceTemplateProviderManager` — resource template provider discovery
- `ArgumentCompletionProviderManager` — shared prompt and resource URI-variable autocompletion
- `EntityTypeManagerInterface` — loading `McpPromptConfig` entities

Notification provider iteration is planned but not yet wired into the factory.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/factory/map-mcp-server-factory.md)
<!-- kk:related:end -->
