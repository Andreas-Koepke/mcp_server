---
type: map
title: WWW-Authenticate header on JSON-RPC -32001 is OAuth2-only
description: >-
  Observing JSON-RPC -32001 to set WWW-Authenticate: Bearer lives in the OAuth2
  companion project; core does not do this.
tags:
  - auth
  - oauth2
  - jsonrpc
  - headers
kk_schema_version: 3
kk_id: map-auth-error-www-authenticate-header
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
A subscriber may observe JSON-RPC auth-error codes (`-32001`) on outbound responses and set HTTP 401 with a `WWW-Authenticate: Bearer realm="mcp_server"` header. This behavior is implemented in the OAuth2 companion project, not in core `mcp_server`.

When working on RFC 6750 / RFC 9728 bearer-token semantics or `WWW-Authenticate` header construction, look outside this repository — core stays out of the bearer-token negotiation path.
