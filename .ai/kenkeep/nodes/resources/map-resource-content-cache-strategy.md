---
type: map
title: ResourceContentCache stores content in core's variation cache
description: >-
  Content is keyed by URI in core's VariationCache, with the access result as
  initial cacheability, so each caller gets their own variation. Access is
  never cached.
tags:
  - resources
  - cache
  - variation
  - access
kk_schema_version: 3
kk_id: map-resource-content-cache-strategy
kk_derived_from: []
kk_relates_to:
  - practice-cacheable-resource-content-dto
kk_depends_on: []
kk_confidence: high
---
`ResourceContentCache::generate()` (`src/Resource/ResourceContentCache.php`) is the single place the access-check, cache-lookup, cache-store flow lives — both the resource-provider and resource-template-provider registration closures delegate to it.

It stores content in core's `VariationCache` (service `mcp_server.variation_cache.resource`, over the `default` bin), the same store `RenderCache` uses, under the keys `['mcp_resource', hash('sha256', $uri)]`. The URI is hashed because clients control it and `VariationCache` joins keys and resolved context keys with `:`, so a raw URI ending in `:[user]=3` would spell another caller's cache ID and read their entry. The access result's cacheability is the initial cacheability for both `get()` and `set()`. On a miss it invokes the content callback, merges the access result's cacheability into the DTO, and stores the DTO itself with its contexts, tags and max-age. The stored metadata lets a hit rebuild the client hints, merged with the current access result, whose max-age can be shorter. `VariationCache` writes redirects that hold context tokens and resolves them for the current caller on every lookup, so callers with different context values get different entries.

An earlier version stored the first caller's resolved context keys in a pointer at `mcp_resource:{uri}` and reused them for everyone, so a second user with view access got the first user's content (#3585956). `ResourceContentCacheTest` reads one resource as two users to guard against that.

Two invariants matter when changing this. The access callback runs on **every** call before any cache lookup and its result is never cached — a denial raises `Mcp\Exception\ResourceNotFoundException` regardless of cache state. And a DTO with max-age 0 skips both reads and writes for content, which is how plugins opt out ([[practice-cacheable-resource-content-dto]]). A `NULL` from the content callback raises the same `ResourceNotFoundException`, not an empty result, so a denied read can't be told apart from a missing resource. The SDK's `ReadResourceHandler` maps that exception to a resource-not-found JSON-RPC error; any other exception becomes `-32603`.

`generate()` returns a `ReadResourceResult` carrying `ttlMs` and `cacheScope` ([[practice-cacheable-resource-content-dto]]). The scope depends on the current caller, so it is worked out on every read and never stored; the SDK sends a handler-built result as is, and its 2026-07-28 codec only fills hints a result leaves out. SDK 0.9 also sends the hints to 2025-era clients as extra result members; 0.10 strips them there. A hit sends the time its entry has left (the item's `expire` minus the request time) rather than the stored max-age, so a client copy never outlives the server's.
