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

Enablement is driven by the `mcp_server.resource_template_providers` config object (not config entities), with per-entry `id`, `enabled`, and `configuration`. Core ships no admin form for this config — the admin UI companion project owns the form at `/admin/config/services/mcp-server/resource-templates`.

During server build, `McpServerFactory::registerResources()` reads that config, filters for enabled plugins, instantiates each via the manager, resolves completion providers per template URI, and registers templates with the SDK via `$builder->add()`. Core ships no resource template providers; concrete ones live in the examples companion project.

<!-- kk:related:start -->
# Related

- Related: [practice-completion-provider-plugin-contract](/prompts/practice-completion-provider-plugin-contract.md)
- Related: [map-completion-provider-wiring](/prompts/map-completion-provider-wiring.md)
<!-- kk:related:end -->
