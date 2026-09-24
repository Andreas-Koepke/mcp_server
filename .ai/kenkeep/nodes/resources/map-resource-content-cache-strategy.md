---
type: map
title: ResourceContentCache uses a two-key variation-pointer scheme
description: >-
  A pointer at mcp_resource:{uri} stores the resolved context suffix; the
  payload lives at mcp_resource:{uri}:{suffix}. Access is never cached.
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

It mirrors Drupal render caching with two entries per URI:

1. A variation pointer at `mcp_resource:{uri}` holding the resolved context suffix string.
2. The actual `ResourceContents` payload at `mcp_resource:{uri}:{suffix}`, where the suffix comes from `CacheContextsManager::convertTokensToKeys()`.

A lookup reads the pointer, reconstructs the keyed entry, and returns it. On miss it invokes the content callback, merges the access result's cacheability into the DTO, derives the suffix, and writes both entries with the DTO's cache tags and max-age.

Two invariants matter when changing this. The access callback runs on **every** call before any cache lookup and its result is never cached — a denial raises `Mcp\Exception\ResourceNotFoundException` regardless of cache state. And a DTO with max-age 0 skips both reads and writes for content, which is how plugins opt out ([[practice-cacheable-resource-content-dto]]). A `NULL` from the content callback raises the same `ResourceNotFoundException`, not an empty result, so a denied read can't be told apart from a missing resource. The SDK's `ReadResourceHandler` maps that exception to a resource-not-found JSON-RPC error; any other exception becomes `-32603`.

The pointer holds only one suffix at a time, so a resource whose contexts vary per user will thrash the pointer rather than keep parallel variants warm.
