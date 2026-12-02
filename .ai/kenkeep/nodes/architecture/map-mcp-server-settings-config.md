---
type: map
title: mcp_server.settings keys and which ones are read
description: >-
  default_server is the only key: it names the mcp_server entity
  DefaultServerResolver answers with at the base path, is nullable, and is
  cleared or repointed by McpServer's lifecycle hooks.
tags:
  - configuration
  - settings
  - resolver
kk_schema_version: 3
kk_id: map-mcp-server-settings-config
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-entity
  - map-server-resolver-chain
  - practice-session-ttl-not-configurable
  - map-mcp-base-path-parameter
kk_depends_on: []
kk_confidence: high
---
The `mcp_server.settings` config object (schema in `config/schema/mcp_server.schema.yml`, defaults in `config/install/mcp_server.settings.yml`) holds:

- `default_server` (default `default`) — the ID of the `mcp_server` config entity that answers at the base path when no other resolver claims the request. Read by `DefaultServerResolver` — see [[map-server-resolver-chain]]. Nullable, validated by `ConfigExists`, and kept coherent by `McpServer`'s lifecycle hooks: deleting the named server clears it, renaming repoints it.

The former `pending.*` subtree (poll/timeout settings for async coordination) was removed: nothing ever read it, and the object is now `FullyValidatable`, so unknown keys are rejected. Sites that installed before servers were config entities get there through `mcp_server_post_update_create_default_server()` in `mcp_server.post_update.php`: it builds the `default` entity from the old `server_name`/`server_version`/`server_instructions`/`pagination_limit` values (because `config/install` is not applied on update, `/mcp` would otherwise 404), then drops those keys and `pending`.

`McpServer::postSave()` and `postDelete()` only rewrite `default_server` outside a config import; during sync the directory being imported is canonical for this object.

Server name, version, instructions, and pagination limit are no longer settings. They live on each `mcp_server` entity — see [[map-mcp-server-entity]]. Session TTL is deliberately not configurable either — see [[practice-session-ttl-not-configurable]]. The endpoint path is a container parameter rather than config — see [[map-mcp-base-path-parameter]].

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-entity](/architecture/map-mcp-server-entity.md)
- Related: [map-server-resolver-chain](/http/map-server-resolver-chain.md)
- Related: [practice-session-ttl-not-configurable](/sessions/practice-session-ttl-not-configurable.md)
- Related: [map-mcp-base-path-parameter](/http/map-mcp-base-path-parameter.md)
<!-- kk:related:end -->
