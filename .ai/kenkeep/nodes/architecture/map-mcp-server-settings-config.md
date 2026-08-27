---
type: map
title: mcp_server.settings keys and which ones are read
description: >-
  default_server names the mcp_server entity DefaultServerResolver answers with
  at the base path; the pending.* subtree is declared but unread in core.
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

- `default_server` (default `default`) — the ID of the `mcp_server` config entity that answers at the base path when no other resolver claims the request. Read by `DefaultServerResolver` — see [[map-server-resolver-chain]].
- `pending.poll_interval_ms` (`300`), `pending.sampling_timeout` (`25`), `pending.elicitation_timeout` (`600`) — declared for async request/response coordination. Nothing in core reads them; treat as reserved-but-inert until a consumer exists.

Server name, version, instructions, and pagination limit are no longer settings. They live on each `mcp_server` entity — see [[map-mcp-server-entity]]. Session TTL is deliberately not configurable either — see [[practice-session-ttl-not-configurable]]. The endpoint path is a container parameter rather than config — see [[map-mcp-base-path-parameter]].

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-entity](/architecture/map-mcp-server-entity.md)
- Related: [map-server-resolver-chain](/http/map-server-resolver-chain.md)
- Related: [practice-session-ttl-not-configurable](/sessions/practice-session-ttl-not-configurable.md)
- Related: [map-mcp-base-path-parameter](/http/map-mcp-base-path-parameter.md)
<!-- kk:related:end -->
