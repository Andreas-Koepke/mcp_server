---
type: map
title: 'McpServer config entity is a tool profile, not an access boundary'
description: >-
  The mcp_server config entity names a tool set (null = every enabled tool, list
  = allowlist) plus handshake metadata; one entity per server profile.
tags:
  - entity
  - configuration
  - servers
  - tools
kk_schema_version: 3
kk_id: map-mcp-server-entity
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
  - map-mcp-server-settings-config
kk_depends_on: []
kk_confidence: high
---
`McpServer` (`src/Entity/McpServer.php`, entity type `mcp_server`, config prefix `mcp_server.server.*`) is the unit `McpServerFactory` builds from. A server is a **profile, not an access boundary**: it names a tool set and the handshake metadata, and the endpoint permission and tool-level checks decide who may call what.

Properties: `label` (the handshake server name), `server_version`, `server_instructions` (nullable), `pagination_limit` (1–1000), `tools`, `status`.

`tools` is either `null` or a list of tool plugin IDs:

- `null` exposes every enabled tool plugin. `config/install/mcp_server.server.default.yml` ships the `default` server this way so a fresh install answers at the base path with no configuration.
- A list is an allowlist. An empty list exposes nothing. `exposesTool()` and `exposesAllTools()` are the two questions the factory asks.

Tool configuration does not live here. Bridge modules keep one config entity per tool (`mcp_server_tool_bridge`'s `mcp_tool_config`, which also carries `mcp_server_oauth` third-party settings); the server only references plugin IDs.

`calculateDependencies()` adds a `module` dependency for the provider of every listed plugin. `onDependencyRemoval()` drops tools whose provider is being uninstalled and keeps the server, so uninstalling a tool-providing module never deletes a server. Unknown plugin IDs left behind by other means are skipped and logged by the factory.

`mcp_server.settings:default_server` names the entity used when nothing more specific is chosen — see [[map-mcp-server-settings-config]]. Admin forms are out of scope for core; the `administer mcp server` permission exists for the companion UI project.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/factory/map-mcp-server-factory.md)
- Related: [map-mcp-server-settings-config](/architecture/map-mcp-server-settings-config.md)
<!-- kk:related:end -->
