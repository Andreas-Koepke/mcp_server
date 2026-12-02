---
type: map
title: 'MCP routes hang off /mcp, overridable via mcp_server.base_path'
description: >-
  mcp_server.handle and mcp_server.handle_server default to /mcp and
  /mcp/{mcp_server}; McpRouteSubscriber rewrites both from the
  mcp_server.base_path container parameter.
tags:
  - http
  - routing
  - configuration
  - deployment
kk_schema_version: 3
kk_id: map-mcp-base-path-parameter
kk_derived_from: []
kk_relates_to:
  - map-exception-subscriber-json-rpc-rewrite
  - map-http-and-stdio-entrypoints
kk_depends_on: []
kk_confidence: high
---
`mcp_server.routing.yml` declares `mcp_server.handle` at `path: '/mcp'` and `mcp_server.handle_server` at `path: '/mcp/{mcp_server}'`, but those values are only effective defaults. `McpRouteSubscriber` (`src/Routing/McpRouteSubscriber.php`) runs on every route rebuild and rewrites both from the `mcp_server.base_path` container parameter, declared in `mcp_server.services.yml`: the base route gets the parameter verbatim, the per-server route gets it with `/{mcp_server}` appended.

Sites relocate the endpoints by redeclaring the parameter in their own `services.yml`:

```yaml
parameters:
  mcp_server.base_path: '/api/mcp'
```

The subscriber asserts the value starts with `/` and does not end with `/`. Because assertions are compiled out in production, a malformed value fails silently there — validate it in development.

When changing this, remember the endpoint path is not a constant: never hardcode `/mcp` in access checks, tests, or docs without noting it is the default. Route names are the stable identifiers — `McpRouteSubscriber::ROUTE_BASE`, `ROUTE_SERVER`, and the `ROUTES` list — and that is what [[map-exception-subscriber-json-rpc-rewrite]] keys on.

<!-- kk:related:start -->
# Related

- Related: [map-exception-subscriber-json-rpc-rewrite](/http/map-exception-subscriber-json-rpc-rewrite.md)
- Related: [map-http-and-stdio-entrypoints](/http/map-http-and-stdio-entrypoints.md)
<!-- kk:related:end -->
