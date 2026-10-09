---
type: practice
title: Map auth denials to HTTP 401/403 and JSON-RPC -32001/-32002
description: >-
  Endpoint permission denials go through McpExceptionSubscriber; per-call
  denials are answered by transport middleware. Both share the same codes.
tags:
  - auth
  - errors
  - http
  - exceptions
kk_schema_version: 3
kk_id: practice-auth-error-http-status-mapping
kk_derived_from: []
kk_relates_to:
  - map-exception-subscriber-json-rpc-rewrite
kk_depends_on: []
kk_confidence: high
---
Two paths deny an MCP request, and both use the same code pairing. The `/mcp` route's `_permission: 'access mcp server'` check raises `AccessDeniedHttpException`, which `McpExceptionSubscriber` rewrites, see [[map-exception-subscriber-json-rpc-rewrite]]. A per-call policy denies inside the PSR-15 transport stack and returns its own PSR-7 response, which never reaches the kernel exception path.

Use `401` for missing or invalid credentials and `403` for valid credentials lacking the required scope; `401` carries JSON-RPC `-32001` and `403` carries `-32002`. Reason strings (`authentication_required`, `insufficient_scope`) align with OAuth2 / RFC 6750 error codes so downstream `WWW-Authenticate` handling stays consistent.
