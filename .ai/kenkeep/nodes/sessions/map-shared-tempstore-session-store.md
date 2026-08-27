---
type: map
title: SharedTempStoreSessionStore backs MCP session persistence
description: >-
  SharedTempStoreSessionStore implements SDK SessionStoreInterface, persisting
  sessions to the mcp_sessions SharedTempStore collection with a per-server key
  prefix.
tags:
  - sessions
  - storage
  - tempstore
  - sdk
kk_schema_version: 3
kk_id: map-shared-tempstore-session-store
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
kk_depends_on: []
kk_confidence: high
---
`SharedTempStoreSessionStore` lives at `src/Session/SharedTempStoreSessionStore.php` and implements the SDK's `SessionStoreInterface`. It persists raw session data to the `mcp_sessions` SharedTempStore collection, which is backed by `key_value_expire`.

The store exposes `exists()`, `read()`, `write()`, `destroy()`, and `gc()`. The module declares no custom database tables; all session state lives in the `mcp_sessions` SharedTempStore collection.

The collection is opened per operation through a private `store()` accessor, with the owner set to the current user's numeric ID at that moment. The service is shared and constructed before any request or Drush command runs, so resolving the owner in the constructor would record whoever was current at container build time instead of an account an entry point switched to later. Ownership is informational only because the store uses unconditional get, set, and delete. `tests/src/Kernel/Session/SharedTempStoreSessionStoreTest.php` covers the owner following an account switch.

`forServer(string $server_id)` returns a clone whose keys are prefixed with `<server_id>:`. `McpServerFactory` calls it for every build so a session ID issued by one server cannot be resumed against another server with a different tool set. The prefix is the only difference; the collection and owner are shared. The factory only applies it when the injected store is this class, so a site that swaps in its own `SessionStoreInterface` keeps a single namespace.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/factory/map-mcp-server-factory.md)
<!-- kk:related:end -->
