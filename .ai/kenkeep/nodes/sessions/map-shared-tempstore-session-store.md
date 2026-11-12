---
type: map
title: SharedTempStoreSessionStore backs MCP session persistence
description: >-
  SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting
  sessions to the mcp_sessions SharedTempStore collection.
tags:
  - sessions
  - storage
  - tempstore
  - sdk
kk_schema_version: 3
kk_id: map-shared-tempstore-session-store
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`SharedTempStoreSessionStore` lives at `src/Session/SharedTempStoreSessionStore.php` and implements the SDK's `SessionStoreInterface`. It persists raw session data to the `mcp_sessions` SharedTempStore collection, which is backed by `key_value_expire`.

The store exposes `exists()`, `read()`, `write()`, `destroy()`, and `gc()`. The module declares no custom database tables; all session state lives in the `mcp_sessions` SharedTempStore collection.

The collection is opened per operation through a private `store()` accessor, with the owner set to the current user's numeric ID at that moment. The service is shared and constructed before any request or Drush command runs, so resolving the owner in the constructor would record whoever was current at container build time instead of an account an entry point switched to later. Ownership is informational only because the store uses unconditional get, set, and delete. `tests/src/Kernel/Session/SharedTempStoreSessionStoreTest.php` covers the owner following an account switch.

The store's owner does not decide who may use a session. The SDK does: since mcp/sdk 0.10 it stores a fingerprint of the principal that opened the session and answers `404` to a request of any other principal, including a `DELETE`. It checks the principal before it waits for the session lock, so another account can neither see a session as busy nor hold its lock. `McpServerController` sets the principal from the `mcp_server.principal_resolver` service, which returns `user:<uid>` by default; anonymous callers share `user:0`. A session stored before the upgrade has no fingerprint and answers `404`, so clients open a new one (#3585966).
