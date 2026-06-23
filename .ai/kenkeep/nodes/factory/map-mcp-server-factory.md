---
schema_version: 2
id: map-mcp-server-factory
title: McpServerFactory builds per-request Server instances
kind: map
tags:
  - sdk
  - server
  - factory
  - lifecycle
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  McpServerFactory::create() uses the SDK builder to construct a fresh Server
  per request; the factory itself is shared.
---
`McpServerFactory::create()` lives in `src/McpServerFactory.php` and calls the SDK builder chain: `setServerInfo`, `setPaginationLimit`, `setLogger`, `setEventDispatcher`, `setSession`, then `build()`.

The `mcp_server.server` service is **not shared** — a fresh `Server` is created per request. The factory service `mcp_server.server.factory` is shared.

Settings come from the `mcp_server.settings` config object (`server_name`, `server_version`, `pagination_limit`).
