---
type: map
title: hook_mcp_server_instructions_alter is the module's only hook
description: >-
  Modules refine the initialize-handshake instructions per server via
  hook_mcp_server_instructions_alter(&$instructions, McpServer $server); empty
  or NULL omits the field.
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
  - map-mcp-server-entity
kk_depends_on: []
kk_confidence: high
---
`mcp_server.api.php` documents exactly one hook, `hook_mcp_server_instructions_alter(?string &$instructions, McpServer $server): void`. MCP lets a server return a server-level `instructions` string in its initialize response, delivered to every client on connect.

`McpServerFactory::buildInstructions()` starts from the server entity's `server_instructions` property, passes it by reference through `$moduleHandler->alter('mcp_server_instructions', $instructions, $server)`, then returns it only if it is a non-empty string after `trim()` — otherwise `NULL`, and the SDK omits the field.

This is the intended way for a companion module to point agents at its own tools without owning the site's configuration. The second argument lets an implementation vary instructions per server (`$server->id()`, `$server->getTools()`), which matters once a site runs more than one server profile. Because the first parameter is by reference and nullable, an implementation must handle receiving `NULL` as well as an existing string it may append to or replace.

The value is computed per `Server` build, and a fresh `Server` is built for every request — see [[map-mcp-server-factory]] — so an implementation may vary instructions by current user or request without caching concerns.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/factory/map-mcp-server-factory.md)
- Related: [map-mcp-server-entity](/map-mcp-server-entity.md)
<!-- kk:related:end -->
