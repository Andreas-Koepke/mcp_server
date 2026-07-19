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
