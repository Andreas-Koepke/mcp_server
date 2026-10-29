---
type: map
title: The SDK serializes requests per Mcp-Session-Id with a Drupal lock
description: >-
  McpServerFactory passes LockBackendSessionLock to Builder::setSessionLock();
  the SDK holds lock 'mcp_session:<sha256 of session id>' per session write
  and answers 503 on timeout.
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
`McpServerFactory::create()` passes the `mcp_server.session_lock` service, `LockBackendSessionLock`, to `Builder::setSessionLock()`. It implements the SDK's `SessionLockInterface` on Drupal's `lock` service with the lock name `mcp_session:` . `hash('sha256', $session_id)`. `McpServerController` takes no lock itself.

The SDK decides when to lock. `Protocol` holds the lock from before it reads a session until it saves it, and releases it while a tool waits on the client, so the client's answer to `ClientGateway::elicit()` or `sample()` gets in. The SSE loop's polls use `tryAcquire()` and skip a tick when another request holds the lock. Storing what a resumed tool yields, and saving its session once it returns, wait for the lock.

`acquire()` waits up to 30 seconds in total. `LockBackendInterface::wait()` returns as soon as the lock looks free, and with several requests on one session another waiter can take it first, so a lost race waits again with whatever is left of the timeout (#3585955). A request that still has no lock after that gets HTTP 503 with a JSON-RPC error from the SDK. Requests without a session (the `initialize` handshake and protocol `2026-07-28`) take no lock.

A tool can suspend inside a database transaction. A release in that transaction is invisible to other requests, and a rollback restores the semaphore row, so `LockBackendSessionLock` defers the release until the transaction ends. While deferred, the session stays locked and the client's answer waits for the lock lease.

Session state lives in a SharedTempStore; see [[map-shared-tempstore-session-store]]. The SDK saves the session as one blob, so every write after the session exists must hold the lock or it can drop another request's change, such as a stored answer.
