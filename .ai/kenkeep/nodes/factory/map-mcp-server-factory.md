---
type: map
title: McpServerFactory builds per-request Server instances
description: >-
  McpServerFactory::create() uses the SDK builder to construct a fresh Server
  per request; the factory itself is shared.
tags:
  - sdk
  - server
  - factory
  - lifecycle
kk_schema_version: 3
kk_id: map-mcp-server-factory
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory::create()` lives in `src/McpServerFactory.php` and calls the SDK builder chain: `setServerInfo`, `setPaginationLimit`, `setLogger`, `setEventDispatcher`, `setSession`, then `build()`.

The `mcp_server.server` service is **not shared** — a fresh `Server` is created per request. The factory service `mcp_server.server.factory` is shared.

Settings come from the `mcp_server.settings` config object (`server_name`, `server_version`, `pagination_limit`).
