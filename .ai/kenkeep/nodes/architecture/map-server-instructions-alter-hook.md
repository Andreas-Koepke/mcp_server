---
type: map
title: hook_mcp_server_instructions_alter refines the handshake instructions
description: >-
  Modules refine the initialize-handshake instructions string via
  hook_mcp_server_instructions_alter(); empty or NULL omits the field.
tags:
  - hooks
  - api
  - instructions
  - handshake
  - extension-point
kk_schema_version: 3
kk_id: map-server-instructions-alter-hook
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
kk_depends_on: []
kk_confidence: high
---
`mcp_server.api.php` documents two hooks: `hook_mcp_server_instructions_alter(?string &$instructions): void`, described here, and `hook_mcp_server_tool_access()`, described in [[map-tool-plugin-interface-and-base]]. MCP lets a server return a server-level `instructions` string in its initialize response, delivered to every client on connect.

`McpServerFactory::buildInstructions()` reads the `server_instructions` setting, passes it by reference through `$moduleHandler->alter('mcp_server_instructions', ...)`, then returns it only if it is a non-empty string after `trim()` — otherwise `NULL`, and the SDK omits the field.

This is the intended way for a companion module to point agents at its own tools without owning the site's configuration. Because the parameter is by reference and nullable, an implementation must handle receiving `NULL` (no setting configured) as well as an existing string it may append to or replace.

The value is computed per `Server` build, and `mcp_server.server` is `shared: false` — see [[map-mcp-server-factory]] — so an implementation may vary instructions by current user or request without caching concerns.
