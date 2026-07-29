---
type: map
title: DrupalDiscoveryCache adapts cache.discovery to PSR-16
description: >-
  A deliberately partial PSR-16 implementation over the cache.discovery bin; the
  multi-item methods throw BadMethodCallException.
tags:
  - cache
  - discovery
  - psr-16
  - sdk
kk_schema_version: 3
kk_id: map-discovery-cache-adapter
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`DrupalDiscoveryCache` (`src/Cache/DrupalDiscoveryCache.php`) is a readonly PSR-16 `CacheInterface` backed by Drupal's `cache.discovery` bin. It exists so the SDK's `CachedDiscoverer` can persist attribute-discovery results across requests.

It is intentionally incomplete: `getMultiple()`, `setMultiple()`, and `deleteMultiple()` throw `\BadMethodCallException` because `CachedDiscoverer` only ever calls `get()`, `set()`, and `clear()`. A `NULL` TTL maps to `Cache::PERMANENT`.

When changing this, note that `clear()` calls `deleteAll()` on the shared `cache.discovery` bin — it wipes far more than MCP entries. Do not call it as a targeted invalidation.
