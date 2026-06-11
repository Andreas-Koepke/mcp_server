---
schema_version: 2
id: map-auth-error-www-authenticate-header
title: WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only
kind: map
tags:
  - auth
  - oauth2
  - jsonrpc
  - headers
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2
  companion project; core does not do this.
---
A subscriber may observe JSON-RPC auth-error codes (`-32001`) on outbound responses and set HTTP 401 with a `WWW-Authenticate: Bearer realm="mcp_server"` header. This behavior is implemented in the OAuth2 companion project, not in core `mcp_server`.

When working on RFC 6750 / RFC 9728 bearer-token semantics or `WWW-Authenticate` header construction, look outside this repository — core stays out of the bearer-token negotiation path.
