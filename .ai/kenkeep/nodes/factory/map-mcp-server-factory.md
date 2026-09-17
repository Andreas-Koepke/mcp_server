---
type: map
title: McpServerFactory builds a Server from an McpServer entity
description: >-
  McpServerFactory::create(McpServer) builds a fresh SDK Server per request from
  one server entity chosen by the caller; exposedTools() decides the tool set
  for both the build and drush mcp:tools.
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
  - map-server-resolver-chain
  - map-http-and-stdio-entrypoints
kk_depends_on: []
kk_confidence: high
---
`McpServerFactory::create(McpServer $server)` lives in `src/McpServerFactory.php` and builds one SDK `Server` from one `mcp_server` config entity ([[map-mcp-server-entity]]). Callers choose the entity: the HTTP controller takes it from the route parameter or the resolver chain ([[map-server-resolver-chain]]), the Drush command from `--server` or the chain.

The builder chain is `setServerInfo(label, server_version)`, `setInstructions`, `setPaginationLimit`, `setLogger`, `setEventDispatcher`, `setSession`, `setContainer`, then `build()`. The session store handed to `setSession()` comes from `SessionStoreFactory::get($server)`, one collection per server, so sessions cannot cross servers — see [[map-shared-tempstore-session-store]].

`exposedTools(McpServer $server)` is the one place the configured tool set is decided: it walks every discovered tool plugin definition, skips any the server does not expose (`McpServer::exposesTool()`), then applies the plugin's own `isEnabled()`, MCP `NameValidator`, and first-wins on duplicate names, returning instantiated plugins keyed by wire name — an account-independent inventory. Plugin IDs listed on the server but not discovered are logged at warning level and ignored rather than failing the build. `registerTools()` turns that map into SDK `Tool` objects, additionally skipping tools whose `checkAccess()` denies the current account, so the wire is gated per account while the listing stays an inventory; `drush mcp:tools` prints the inventory ([[map-http-and-stdio-entrypoints]]). Keep new account-independent gates in `exposedTools()` so the listing and the configured exposure never disagree; per-account access lives in `registerTools()`. Tools registered through `addDiscovery()` (SDK attribute discovery) bypass all of these gates and the inventory: they are module-level extensions loaded on every server, pinned by `DiscoveredToolsBypassGatesTest`.

There is no shared `Server` service: a fresh `Server` is built per request from the factory service `mcp_server.server.factory`, which is shared.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-entity](/architecture/map-mcp-server-entity.md)
- Related: [map-shared-tempstore-session-store](/sessions/map-shared-tempstore-session-store.md)
- Related: [map-server-resolver-chain](/http/map-server-resolver-chain.md)
<!-- kk:related:end -->
