---
type: map
title: Core sets WWW-Authenticate on JSON-RPC -32001 and -32002
description: >-
  McpExceptionSubscriber emits Bearer realm on 401/-32001 and
  error="insufficient_scope" on 403/-32002; the OAuth2 companion matches these codes.
tags:
  - auth
  - oauth2
  - jsonrpc
  - headers
kk_schema_version: 3
kk_id: map-auth-error-www-authenticate-header
kk_derived_from: []
kk_relates_to:
  - map-companion-projects
  - map-exception-subscriber-json-rpc-rewrite
kk_depends_on: []
kk_confidence: high
---
Core `mcp_server` does construct `WWW-Authenticate` headers. `McpExceptionSubscriber::buildResponse()` sets them alongside the JSON-RPC error body on the `mcp_server.handle` route:

- HTTP 401 / JSON-RPC `-32001` → `WWW-Authenticate: Bearer realm="mcp_server"`
- HTTP 403 / JSON-RPC `-32002` → `WWW-Authenticate: Bearer error="insufficient_scope"`

The `-32001` / `-32002` codes are deliberately identical to the OAuth2 companion project's `AuthenticationErrorSubscriber`, so both modules present the same contract to clients whichever one handles a given denial. Changing a code in one place requires changing it in the other.

Core stops there: it emits the challenge but implements no bearer-token *validation*. RFC 9728 protected-resource metadata discovery and scope enforcement still live in the OAuth2 companion project ([[map-companion-projects]]). The full response-shaping flow is described in [[map-exception-subscriber-json-rpc-rewrite]].
