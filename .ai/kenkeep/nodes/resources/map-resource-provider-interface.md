---
schema_version: 2
id: map-resource-provider-interface
title: 'ResourceProviderInterface: concrete-URI plugins'
kind: map
tags:
  - resources
  - plugins
  - interface
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Plugins discovered via #[ResourceProvider]; enumerate concrete URIs via
  getResources() and serve content via getResourceContent().
---
`ResourceProviderInterface` (`src/Plugin/ResourceProviderInterface.php`) is the contract for concrete-URI resource plugins, discovered via the `#[ResourceProvider]` attribute and instantiated by `ResourceProviderManager` (`src/Plugin/ResourceProviderManager.php`). Unlike resource templates (registered with `Builder::addResourceTemplate()` and surfaced via `resources/templates/list`), providers register fully-qualified URIs via `Builder::addResource()` and appear in `resources/list`.

The interface members are `getResourceType()`, `getResources()` (each entry: `uri`, `name`, optional `description`, `mimeType`, `size`), `getResourceContent(string $uri): ?CacheableResourceContent`, `checkAccess(string $uri, AccountInterface $account): AccessResultInterface`, and `isEnabled()`.

`getResources()` is plural even for single-URI plugins — one plugin can enumerate many concrete resources (e.g. one per vocabulary), each registered as its own resource with its own handler closure. `getResourceContent()` returns a `CacheableResourceContent` DTO wrapping `uri`, `mimeType`, and either `text` (UTF-8) or `blob` (binary), aligned with the SDK's `ResourceContents` wire shape.
