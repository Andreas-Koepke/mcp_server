---
schema_version: 2
id: map-mcp-name-validator
title: 'MCP NameValidator rejects '':'' in tool, prompt, and resource names'
kind: map
tags:
  - mcp
  - sdk
  - validation
  - naming
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  `Mcp\Capability\Tool\NameValidator` from mcp/sdk validates wire names and
  rejects the ':' character.
---
`Mcp\Capability\Tool\NameValidator` is the SDK-side validator that rejects `:` in tool, prompt, and resource names. This constraint drives `mcp_server`'s choice to remap derivative separators at discovery time for any plugin manager whose IDs are exposed as MCP wire names.
