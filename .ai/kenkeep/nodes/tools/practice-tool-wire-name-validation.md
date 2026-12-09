---
type: practice
title: Validate tool wire names against MCP NameValidator regex
description: >-
  Registration enforces `^[a-zA-Z0-9_.\-]{1,64}$` per MCP spec; bad names are
  skipped with a warning, not fatal.
tags:
  - tools
  - validation
  - mcp-protocol
kk_schema_version: 3
kk_id: practice-tool-wire-name-validation
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
When wiring tools into the SDK, `McpServerFactory::registerTools()` runs the published name through the MCP `NameValidator` regex `^[a-zA-Z0-9_.\-]{1,64}$`. That is the encoded plugin ID, unless a `ToolBuildEvent` subscriber renamed the tool, so a rename is validated too. Tools whose wire name fails validation are skipped with a logged warning rather than aborting registration.

Authors of derivers must keep this in mind — derivative IDs that escape the allowed character set silently drop off the catalogue. Subscribers are checked earlier: `ToolPluginManager::findDefinitions()` refuses a new name that fails validation, is another tool's plugin ID, or was already given to another tool, and the tool keeps its previous name. Published names are therefore unique, and settled once for the site, so a user who may not use the tool behind a name never gets another tool under it. There is no `hook_mcp_server_tool_alter()`; `ToolBuildEvent` is the only way to change a tool definition.
