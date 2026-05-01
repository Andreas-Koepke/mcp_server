# Session Persistence

How MCP sessions are stored and managed.

## Storage

`SharedTempStoreSessionStore` (`src/Session/SharedTempStoreSessionStore.php`) implements
the SDK's `SessionStoreInterface`. Persists raw session data to the `mcp_sessions`
SharedTempStore collection, which is backed by `key_value_expire`.
Methods: `exists()`, `read()`, `write()`, `destroy()`, `gc()`.

TTL is the `SharedTempStoreFactory` default (1 week in Drupal 11.x) and is not
module-configurable. Sites needing a different TTL window can decorate
`tempstore.shared`.

## Garbage collection

GC runs automatically via `system_cron()` executing `keyvalue.expirable` garbage
collection. `mcp_server.module` adds no `hook_cron`. `gc()` on the store is a no-op.

## Storage summary

The module declares no custom database tables; all session state lives in the
`mcp_sessions` SharedTempStore collection.
