---
schema_version: 2
id: practice-cacheable-resource-content-dto
title: Declare resource cacheability via CacheableResourceContent
kind: practice
tags:
  - resources
  - cache
  - dto
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Return CacheableResourceContent from getResourceContent(); attach
  CacheableMetadata for variance or max-age 0 to opt out.
---
Resource content is cached automatically by the MCP server layer. Plugins declare cacheability by returning a `CacheableResourceContent` DTO from `getResourceContent()`. Calling `CacheableResourceContent::fromArray($content)` without a `CacheableMetadata` argument stores content with `CACHE_PERMANENT` max-age and no contexts or tags — only appropriate for content that never changes.

To declare variance, pass a `CacheableMetadata` with `addCacheTags(...)` and `addCacheContexts(...)`. To opt out of caching entirely, pass metadata with `setCacheMaxAge(0)`. Plugins do not need to repeat access-result cache contexts or tags in the DTO — the server evaluates `checkAccess()` on every request and merges its cacheability metadata into the stored entry automatically.

The cache key is derived from the expanded URI (e.g. `drupal://entity/node/42`) and resolved cache contexts, so a single plugin instance may serve thousands of distinct URIs cached independently.
