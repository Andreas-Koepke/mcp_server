---
type: map
title: McpCorsConfigPass widens Drupal's cors.config for MCP clients
description: >-
  A compiler pass registered by McpServerServiceProvider adds MCP methods and
  headers to the cors.config container parameter.
tags:
  - http
  - cors
  - compiler-pass
  - container
kk_schema_version: 3
kk_id: map-cors-compiler-pass
kk_derived_from: []
kk_relates_to:
  - practice-omit-sdk-cors-dns-middleware
kk_depends_on: []
kk_confidence: high
---
`McpServerServiceProvider::register()` adds one compiler pass, `McpCorsConfigPass` (`src/CompilerPass/McpCorsConfigPass.php`). It mutates the `cors.config` container parameter in place, merging in:

- methods `GET`, `POST`, `DELETE`, `OPTIONS` (required by the MCP Streamable HTTP spec);
- headers `content-type`, `mcp-protocol-version`, `mcp-session-id`.

It no-ops when `cors.config` is not defined, and it only ever adds — it never removes an origin or narrows an existing policy. Enabling CORS at all is still the site's decision in `services.yml`; this pass just ensures that once enabled, the MCP-specific verbs and headers are not rejected. That is what lets browser-based clients such as MCP Inspector connect.

This is why the SDK's own CORS middleware is redundant here ([[practice-omit-sdk-cors-dns-middleware]]): CORS is owned by Drupal's container, one layer below the transport.
