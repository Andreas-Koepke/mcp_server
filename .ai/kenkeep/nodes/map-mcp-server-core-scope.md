---
schema_version: 2
id: map-mcp-server-core-scope
title: mcp_server core scope and dependencies
kind: map
tags:
  - scope
  - architecture
  - dependencies
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Core runtime: MCP protocol impl, plugin managers, HTTP/STDIO transports. No
  Drupal module deps; requires only php + mcp/sdk.
---
`mcp_server` is the core runtime only: the MCP protocol implementation, plugin managers, and the HTTP and STDIO transports. It has no Drupal module dependencies and requires only `php` and `mcp/sdk` at the Composer level.

This boundary is deliberate. Anything outside the protocol runtime and its extension points lives in a separate companion project (see the companion-projects node). When deciding where new functionality belongs, ask whether it is part of the protocol runtime or an optional integration — only the former goes in core.
