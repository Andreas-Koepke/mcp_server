---
type: practice
title: Keep getResources() cheap; defer work to getResourceContent()
description: >-
  getResources() runs on every resources/list call; do enumeration only and push
  content generation into getResourceContent().
tags:
  - resources
  - performance
  - practice
kk_schema_version: 3
kk_id: practice-keep-getresources-cheap
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
`getResources()` must stay cheap — limit it to enumerating URIs and their metadata. Defer any content building, serialization, or heavy entity loads to `getResourceContent()`, which is only invoked when a client actually reads a specific URI.

The server is built for every request, and the build registers every listed resource, so a provider's list feeds every request, not only `resources/list`. `ResourceListCache` (`src/Resource/ResourceListCache.php`) therefore stores each provider's list in core's variation cache under the plugin ID and configuration, and `getResources()` runs again only on a miss. The plugin's own cacheability (`ResourceProviderInterface` extends `CacheableDependencyInterface`) describes the list: a list built from an entity query declares the entity type's list cache tag, a list that depends on the current user declares the matching contexts, and max-age 0 builds it on every request. `ResourceProviderBase` defaults to a permanent list with no tags or contexts, like `CacheableResourceContent` without metadata ([[practice-cacheable-resource-content-dto]]).

This matters more for providers than templates because providers can enumerate many concrete URIs from a single plugin (e.g. one entry per vocabulary or content type). Resource template lists are not cached.
