---
type: map
title: 'MCP NameValidator rejects '':'' in tool, prompt, and resource names'
description: >-
  `Mcp\Server\Capability\Tool\NameValidator` from mcp/sdk validates wire names and
  rejects the ':' character.
tags:
  - mcp
  - sdk
  - validation
  - naming
kk_schema_version: 3
kk_id: map-mcp-name-validator
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`Mcp\Server\Capability\Tool\NameValidator` is the SDK-side validator that rejects `:` in tool, prompt, and resource names. This constraint drives `mcp_server`'s choice to remap derivative separators at discovery time for any plugin manager whose IDs are exposed as MCP wire names.
