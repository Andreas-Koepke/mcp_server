---
schema_version: 2
id: map-shared-tempstore-session-store
title: SharedTempStoreSessionStore backs MCP session persistence
kind: map
tags:
  - sessions
  - storage
  - tempstore
  - sdk
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting
  sessions to the mcp_sessions SharedTempStore collection.
---
`SharedTempStoreSessionStore` lives at `src/Session/SharedTempStoreSessionStore.php` and implements the SDK's `SessionStoreInterface`. It persists raw session data to the `mcp_sessions` SharedTempStore collection, which is backed by `key_value_expire`.

The store exposes `exists()`, `read()`, `write()`, `destroy()`, and `gc()`. The module declares no custom database tables; all session state lives in the `mcp_sessions` SharedTempStore collection.
