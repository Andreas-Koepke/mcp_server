---
type: map
title: '{{ name }} placeholders are a module convention, not MCP spec'
description: >-
  MCP defines prompt arguments and composed messages but no placeholder syntax;
  {{ name }} is this module's template format.
tags:
  - prompts
  - mcp
  - spec
  - templates
kk_schema_version: 3
kk_id: map-name-placeholders-are-a-module-convention-not-mcp-spec
kk_derived_from: []
kk_relates_to:
  - map-prompt-config-handler
kk_depends_on: []
kk_confidence: high
---
The MCP specification defines prompt argument metadata and the `prompts/get` arguments map, and its examples show argument values appearing inside returned message text, but it does not standardize any interpolation syntax.

`mcp_server` uses `{{ name }}` tokens in `McpPromptConfig` message templates. Other MCP servers may build messages in code or use different placeholder syntax.

<!-- kk:related:start -->
# Related

- Related: [map-prompt-config-handler](/prompts/map-prompt-config-handler.md)
<!-- kk:related:end -->
