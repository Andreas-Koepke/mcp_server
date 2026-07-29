---
type: practice
title: Map auth denials to HTTP via McpAuthorizationDeniedException
description: >-
  Subscribers throw McpAuthorizationDeniedException with a status code; the
  controller catches it and emits the matching HTTP response.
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
Auth failures flow through a single exception class: `McpAuthorizationDeniedException` (`src/Exception/McpAuthorizationDeniedException.php`). A subscriber on `Mcp\Event\RequestEvent` throws it with a reason string and an HTTP status code (e.g. `('authentication_required', 401)` or `('insufficient_scope', 403)`).

The exception unwinds out of the SDK dispatch. `McpServerController` catches it only to rethrow it unlogged (auth denials are routine and should not hit error level); the actual HTTP translation is owned by `McpExceptionSubscriber`, which reads the carried `httpStatus` and emits the JSON-RPC error response — see [[map-exception-subscriber-json-rpc-rewrite]]. Subscribers never write to the response directly; they signal intent via the exception.

Use `401` for missing/invalid credentials and `403` for valid credentials lacking the required scope. Reason strings (`authentication_required`, `insufficient_scope`) align with OAuth2 / RFC 6750 error codes so downstream `WWW-Authenticate` handling stays consistent.
