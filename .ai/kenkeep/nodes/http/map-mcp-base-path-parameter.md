---
type: map
title: 'MCP route path is /mcp, overridable via mcp_server.base_path'
description: >-
  The mcp_server.handle route defaults to /mcp; McpRouteSubscriber rewrites it
  from the mcp_server.base_path container parameter.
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
kk_depends_on: []
kk_confidence: high
---
`mcp_server.routing.yml` declares `mcp_server.handle` at `path: '/mcp'`, but that value is only an effective default. `McpRouteSubscriber` (`src/Routing/McpRouteSubscriber.php`) runs on every route rebuild and overwrites the path with the `mcp_server.base_path` container parameter, declared in `mcp_server.services.yml`.

Sites relocate the endpoint by redeclaring the parameter in their own `services.yml`:

```yaml
parameters:
  mcp_server.base_path: '/api/mcp'
```

The subscriber asserts the value starts with `/` and does not end with `/`. Because assertions are compiled out in production, a malformed value fails silently there — validate it in development.

When changing this, remember the endpoint path is not a constant: never hardcode `/mcp` in access checks, tests, or docs without noting it is the default. Route-name matching (`mcp_server.handle`) is the stable identifier — that is what [[map-exception-subscriber-json-rpc-rewrite]] keys on.
