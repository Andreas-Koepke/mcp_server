---
schema_version: 2
id: practice-derivative-id-dot-separator
title: Use '.' as derivative ID separator for wire-exposed plugin managers
kind: practice
tags:
  - plugins
  - derivatives
  - naming
  - mcp
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  mcp_server swaps Drupal core's ':' derivative separator to '.' at discovery
  for plugin managers whose IDs become MCP wire names.
---
Drupal core encodes derivative plugin IDs as `base_plugin_id:derivative_id`. The MCP `NameValidator` (`Mcp\Capability\Tool\NameValidator`) rejects `:` in tool, prompt, and resource names. Because `mcp_server` exposes plugin IDs directly as MCP wire names, any deriver attached to an `mcp_server` plugin manager producing a `:`-encoded ID would emit an invalid name.

To prevent that, `mcp_server` swaps the encoding to `.` at the discovery layer for plugin managers whose plugin IDs are exposed on the wire.
