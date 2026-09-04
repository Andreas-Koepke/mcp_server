---
type: practice
title: Grant the per-server `access <id> mcp server` permission to MCP-consuming roles
description: >-
  Endpoint access is per server: each McpServer entity generates an
  `access <id> mcp server` permission. The blanket `access mcp server`
  permission no longer exists.
tags:
  - permissions
  - http
  - breaking-change
kk_schema_version: 3
kk_id: practice-access-mcp-server-permission
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
MCP endpoint access is granted per server entity. McpServerPermissions
generates one `access <id> mcp server` permission per McpServer entity
(e.g. `access default mcp server`), carrying the entity as a config
dependency so deleting a server strips the permission from roles.

Both endpoint routes use the `_mcp_server_access` requirement
(McpServerEndpointAccessCheck), which resolves the served entity — the
upcast {mcp_server} or the default server on the base path — and checks
its `use` entity access operation. `administer mcp server` implies `use`
on every server. When no enabled default server exists the base-path
check passes the request through so the controller's 404 answers.

The blanket `access mcp server` permission was removed; grant the
per-server permission to any role that should reach that server's
endpoint. (History: the endpoint originally required `access content`,
then a blanket `access mcp server`.)
