---
type: practice
title: Keep getResources() cheap; defer work to getResourceContent()
description: >-
  getResources() runs when the cached resource list is missing or invalidated;
  do enumeration only and push content generation into getResourceContent().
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

The server registers the listed resources during each build. `McpServerFactory::registerProviderResources()` uses Drupal's variation cache to reuse each provider's descriptors across builds. The provider's cacheability describes the list. Use the entity type's list cache tag for an entity query, declare the matching cache contexts for a user-dependent list, or set max-age to 0 to enumerate on every request. `ResourceProviderBase` defaults to permanent caching without tags or contexts. Saving `mcp_server.resource_providers` invalidates the lists, and the `mcp_server_resource_list:<plugin_id>` tag invalidates one provider's list.

This matters more for providers than templates because providers can enumerate many concrete URIs from a single plugin (e.g. one entry per vocabulary or content type). Resource template lists are not cached.
