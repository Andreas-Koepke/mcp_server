---
type: map
title: SessionStoreFactory builds one SharedTempStore session store per server
description: >-
  SessionStoreFactory::get(McpServer) returns a SharedTempStoreSessionStore over
  the mcp_sessions.<server id> collection; no shared session store service
  exists.
tags:
  - sessions
  - storage
  - tempstore
  - sdk
  - factory
kk_schema_version: 3
kk_id: map-shared-tempstore-session-store
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-factory
kk_depends_on: []
kk_confidence: high
---
`SharedTempStoreSessionStore` (`src/Session/SharedTempStoreSessionStore.php`) implements the SDK's `SessionStoreInterface` over one `SharedTempStore` collection named by its constructor. It exposes `exists()`, `read()`, `write()`, `destroy()`, and `gc()`; the module declares no custom database tables, and all session state lives in `key_value_expire`.

`SessionStoreFactory` (`src/Session/SessionStoreFactory.php`, service `mcp_server.session_store.factory`) is the only place that names collections: `get(McpServer $server)` returns a store over `mcp_sessions.<server id>`. `McpServerFactory` calls it for every build, so a session ID issued by one server cannot be resumed against another server with a different tool set — the collections are disjoint, not merely prefixed. There is no shared session store service; get one through the factory.

The collection is opened per operation through a private `store()` accessor, with the owner set to the current user's numeric ID at that moment. The store is built per request, but entry points can switch accounts after the build (the STDIO command running as a selected user), so resolving the owner at construction would record the wrong account. Ownership is informational only because the store uses unconditional get, set, and delete. `tests/src/Kernel/Session/SharedTempStoreSessionStoreTest.php` covers the owner following an account switch.

<!-- kk:related:start -->
# Related

- Related: [map-mcp-server-factory](/factory/map-mcp-server-factory.md)
<!-- kk:related:end -->
