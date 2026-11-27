---
type: practice
title: Declare resource cacheability via CacheableResourceContent
description: >-
  Return CacheableResourceContent from getResourceContent(); attach
  CacheableMetadata for variance or max-age 0 to opt out.
tags:
  - resources
  - cache
  - dto
kk_schema_version: 3
kk_id: practice-cacheable-resource-content-dto
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Resource content is cached automatically by the MCP server layer. Plugins declare cacheability by returning a `CacheableResourceContent` DTO from `getResourceContent()`. Calling `CacheableResourceContent::fromArray($content)` without a `CacheableMetadata` argument stores content with `CACHE_PERMANENT` max-age and no contexts or tags — only appropriate for content that never changes.

To declare variance, pass a `CacheableMetadata` with `addCacheTags(...)` and `addCacheContexts(...)`. To opt out of caching entirely, pass metadata with `setCacheMaxAge(0)`. Plugins do not need to repeat access-result cache contexts or tags in the DTO — the server evaluates `checkAccess()` on every request and merges its cacheability metadata into the stored entry automatically.

The cache key is derived from the expanded URI (e.g. `drupal://entity/node/42`) and resolved cache contexts, so a single plugin instance may serve thousands of distinct URIs cached independently.

The same metadata becomes the `ttlMs` and `cacheScope` hints of the `resources/read` result. `ttlMs` is the max-age in milliseconds, capped by the `resource_max_ttl` setting (300 seconds by default): `CACHE_PERMANENT` gets the cap and 0 stays 0. Any cache context, including one from the access result, makes the scope `private`; only content that varies by nothing is `public`. So the implicit `CACHE_PERMANENT` default also lets clients keep the content for the full cap.
