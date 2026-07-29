---
type: map
title: Concurrent requests are serialized per Mcp-Session-Id by a Drupal lock
description: >-
  McpServerController acquires lock 'mcp_session:<sha256 of session id>' around
  the whole run, returning 503 on timeout.
tags:
  - http
  - sessions
  - concurrency
  - lock
kk_schema_version: 3
kk_id: map-session-lock-per-mcp-session-id
kk_derived_from: []
kk_relates_to:
  - map-shared-tempstore-session-store
kk_depends_on: []
kk_confidence: high
---
`McpServerController::handle()` reads the `Mcp-Session-Id` request header and, when present, acquires the Drupal lock `mcp_session:` . `hash('sha256', $session_id)` for the duration of `Server::run()`. The lock is released in a `finally` block, so it survives exceptions.

If the first `acquire()` fails, the controller `wait()`s and retries once; a second failure throws `ServiceUnavailableHttpException` with `retryAfter: 1` — the client sees HTTP 503, not a corrupted session.

The consequence is that a single MCP session processes one request at a time. A long-running tool call blocks other requests on the same session; concurrency across *different* sessions is unaffected. Requests with no `Mcp-Session-Id` header (including the initialize handshake) take no lock at all.

Session state itself lives in a SharedTempStore — see [[map-shared-tempstore-session-store]]. The lock guards against interleaved read-modify-write on that store.
