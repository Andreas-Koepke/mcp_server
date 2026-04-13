# Session Persistence

How MCP sessions are stored and managed.

## Storage

`DatabaseSessionStore` (`src/Session/DatabaseSessionStore.php`) implements the SDK's
`SessionStoreInterface`. Persists raw session data to the `mcp_session_queue` table.
Methods: `exists()`, `read()`, `write()`, `destroy()`, `gc()`.

## Lifecycle management

`DbSessionManager` (`src/Session/DbSessionManager.php`) manages session lifecycle using a
separate `mcp_session_metadata` table. Handles creation (UUID v4), validation (returns
`SessionContext`), activity tracking, and TTL-based garbage collection.

TTL comes from `mcp_server.settings.session_ttl`.

## Why two tables

- `mcp_session_queue` — raw session data (SDK interface contract)
- `mcp_session_metadata` — metadata, activity timestamps, TTL tracking
