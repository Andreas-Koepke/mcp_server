---
type: map
title: ChainServerResolver picks the server answering at the base path
description: >-
  Services tagged mcp_server.server_resolver run by priority;
  DefaultServerResolver at -100 loads mcp_server.settings:default_server. Add a
  resolver to vary the base-path server by role or request.
tags:
  - http
  - routing
  - resolver
  - extension-point
  - servers
kk_schema_version: 3
kk_id: map-server-resolver-chain
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
  - map-mcp-server-entity
  - map-mcp-server-settings-config
  - map-http-and-stdio-entrypoints
kk_depends_on: []
kk_confidence: high
---
The base path does not belong to one server. `mcp_server.handle` asks the `mcp_server.server_resolver` service (`ChainServerResolver`, `src/Resolver/ChainServerResolver.php`) which `mcp_server` entity to build, and `McpServerFactory` builds that one — see [[map-mcp-server-factory]] and [[map-mcp-server-entity]].

The chain is a `service_collector` over the `mcp_server.server_resolver` tag. Resolvers implement `ServerResolverInterface::resolve(): ?McpServer`, take no arguments (inject what you need), and return `NULL` to pass. Higher `priority` runs first; the first enabled server wins. A resolver returning a disabled server is skipped, not honored.

Core ships one resolver, `DefaultServerResolver` at priority `-100`, which loads `mcp_server.settings:default_server` ([[map-mcp-server-settings-config]]). Nothing in core resolves by role, header, or path. A site that wants "editors get the authoring server, everyone else gets the read-only one" registers its own resolver:

```yaml
services:
  mymodule.server_resolver.role:
    class: Drupal\mymodule\Resolver\RoleServerResolver
    arguments: ['@current_user', '@entity_type.manager']
    tags:
      - { name: mcp_server.server_resolver, priority: 50 }
```

This is the Commerce store-resolver shape: one normal flow at the base path, customization by adding a resolver rather than by configuring a form.

Resolution is a convenience, not an access control. Every enabled server also answers at `<base>/{id}` ([[map-http-and-stdio-entrypoints]]), so a resolver cannot hide a server from a client that knows its machine name. Tool-level access is where authorization lives.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/map-mcp-server-factory.md)
- Related: [map-mcp-server-entity](/architecture/map-mcp-server-entity.md)
- Related: [map-mcp-server-settings-config](/map-mcp-server-settings-config.md)
- Related: [map-http-and-stdio-entrypoints](/http/map-http-and-stdio-entrypoints.md)
<!-- kk:related:end -->
