---
type: map
title: McpServerFactory builds a Server from an McpServer entity
description: >-
  McpServerFactory::create(?McpServer) builds a fresh SDK Server per request
  from one server entity, defaulting to mcp_server.settings:default_server.
tags:
  - sdk
  - server
  - factory
  - lifecycle
kk_schema_version: 3
kk_id: map-mcp-server-factory
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-entity
  - map-shared-tempstore-session-store
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory::create(?McpServer $server = NULL)` lives in `src/McpServerFactory.php` and builds one SDK `Server` from one `mcp_server` config entity ([[map-mcp-server-entity]]). With no argument it loads the entity named by `mcp_server.settings:default_server` and throws `\RuntimeException` when that entity is missing or disabled.

The builder chain is `setServerInfo(label, server_version)`, `setInstructions`, `setPaginationLimit`, `setLogger`, `setEventDispatcher`, `setSession`, `setContainer`, then `build()`. The session store handed to `setSession()` is scoped to the server ID so sessions cannot cross servers — see [[map-shared-tempstore-session-store]].

`registerTools()` walks every discovered tool plugin definition and skips any the server does not expose (`McpServer::exposesTool()`); a plugin's own `isEnabled()` still applies after that. Plugin IDs listed on the server but not discovered are logged at warning level and ignored rather than failing the build.

The `mcp_server.server` service is **not shared** — a fresh `Server` is created per request. The factory service `mcp_server.server.factory` is shared.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-entity](/map-mcp-server-entity.md)
- Related: [map-shared-tempstore-session-store](/map-shared-tempstore-session-store.md)
<!-- kk:related:end -->
