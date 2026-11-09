---
type: map
title: Resource template provider plugin contract and registration
description: >-
  ResourceTemplateProviderInterface + attribute, config enablement, optional
  URI-variable completion declarations.
tags:
  - resources
  - plugins
  - registration
  - config
  - completion
kk_schema_version: 3
kk_id: map-resource-template-provider-plugin-surface
kk_derived_from: []
kk_relates_to:
  - practice-completion-provider-plugin-contract
  - map-completion-provider-wiring
kk_depends_on: []
kk_confidence: high
---
Resource template providers are Drupal plugins discovered via the `#[ResourceTemplateProvider]` attribute and managed by `ResourceTemplateProviderManager` (`src/Plugin/ResourceTemplateProviderManager.php`). Plugins implement `ResourceTemplateProviderInterface` (`src/Plugin/ResourceTemplateProviderInterface.php`) with `getResourceType()`, `getUriTemplate()` (e.g. `drupal://entity/{entity_type}/{entity_id}`), `getResources()`, `getCompletionProviders(string $uri_template)`, `getResourceContent()`, `checkAccess()`, and `isEnabled()`.

`getCompletionProviders()` returns provider declarations keyed by URI-template variable name. Each value is an ordered list of `{plugin_id, configuration}` pairs referencing the shared `ArgumentCompletionProvider` plugin pool.

A provider turns itself on through `defaultConfiguration()`, the way a tool does; nothing stores which providers are enabled (#3585964).

During server build, `McpServerFactory::registerResources()` walks the manager's definitions, creates each provider, skips it unless `isEnabled()` returns TRUE, resolves completion providers per template URI, and registers templates with the SDK via `$builder->add()`. Core ships no resource template providers; concrete ones live in the examples companion project.

<!-- kk:related:start -->
# Related

- Related: [practice-completion-provider-plugin-contract](/prompts/practice-completion-provider-plugin-contract.md)
- Related: [map-completion-provider-wiring](/prompts/map-completion-provider-wiring.md)
<!-- kk:related:end -->
