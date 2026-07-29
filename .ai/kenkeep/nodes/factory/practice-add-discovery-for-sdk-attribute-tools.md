---
type: practice
title: Register SDK-attribute tool directories via addDiscovery method calls
description: >-
  Modules call addMethodCall('addDiscovery', [basePath, scanDirs]) on
  mcp_server.server.factory to scan for SDK-attribute capabilities.
tags:
  - factory
  - discovery
  - extension-point
  - container
  - sdk
kk_schema_version: 3
kk_id: practice-add-discovery-for-sdk-attribute-tools
kk_derived_from: []
kk_relates_to:
  - map-capability-registration-phases
  - map-discovery-cache-adapter
kk_depends_on: []
kk_confidence: high
---
Beyond Drupal plugins, a module can expose capabilities declared with the SDK's own attributes. It registers a directory to scan from a `ServiceProviderBase::alter()` implementation:

```php
$container
  ->getDefinition('mcp_server.server.factory')
  ->addMethodCall('addDiscovery', [__DIR__, self::DISCOVERY_PATHS]);
```

`McpServerFactory::addDiscovery()` accumulates the `basePath` / `scanDirs` pairs. At build time, if any were registered, `create()` constructs one `CachedDiscoverer` wrapping a `Discoverer`, then adds a `DiscoveryLoader` per registered pair to the SDK builder. When nothing registered a directory the whole discovery block is skipped.

This is the second, distinct registration path — the four Drupal plugin types go through their managers instead ([[map-capability-registration-phases]]). Prefer the plugin types for anything Drupal-native; reach for `addDiscovery()` only to reuse SDK-attribute classes.

Results are cached across requests through `DrupalDiscoveryCache`, a PSR-16 adapter over the `cache.discovery` bin ([[map-discovery-cache-adapter]]), so a cache rebuild is required after adding or changing a discovered class.
