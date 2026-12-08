---
type: map
title: mcp_server.settings keys and which ones are read
description: >-
  server_name, server_version, server_instructions and pagination_limit are
  consumed by McpServerFactory; the pending.* subtree is declared but unread in
  core.
tags:
  - configuration
  - settings
  - factory
kk_schema_version: 3
kk_id: map-mcp-server-settings-config
kk_derived_from: []
kk_relates_to:
  - map-server-instructions-alter-hook
  - practice-session-ttl-not-configurable
  - map-mcp-base-path-parameter
kk_depends_on: []
kk_confidence: high
---
The `mcp_server.settings` config object (schema in `config/schema/mcp_server.schema.yml`, defaults in `config/install/mcp_server.settings.yml`) holds:

- `server_name` (default `Drupal MCP Server`) and `server_version` (`1.0.0`) — passed to `Builder::setServerInfo()`.
- `server_instructions` (nullable) — the base value for [[map-server-instructions-alter-hook]].
- `pagination_limit` (`50`) — normalized by the factory, then `Builder::setPaginationLimit()`.
- `resource_max_ttl` (`300`, seconds) — read by `ResourceContentCache` on every `resources/read`; caps the `ttlMs` hint clients get. Missing on a site installed before it existed, it reads as 0, so clients cache nothing.
- `pending.poll_interval_ms` (`300`), `pending.sampling_timeout` (`25`), `pending.elicitation_timeout` (`600`) — declared for async request/response coordination.

Only the first five are read anywhere in this module; nothing in core reads the `pending.*` subtree. Treat those three keys as reserved-but-inert until a consumer exists.

Session TTL is deliberately *not* here — see [[practice-session-ttl-not-configurable]]. The endpoint path is a container parameter rather than config — see [[map-mcp-base-path-parameter]].
