---
schema_version: 2
id: map-resource-template-provider-plugin-surface
title: Resource template provider plugin contract and registration
kind: map
tags:
  - resources
  - plugins
  - registration
  - config
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  ResourceTemplateProviderInterface + #[ResourceTemplateProvider] attribute,
  config-driven enablement, registered via McpServerFactory.
---
Resource template providers are Drupal plugins discovered via the `#[ResourceTemplateProvider]` attribute and managed by `ResourceTemplateProviderManager` (`src/Plugin/ResourceTemplateProviderManager.php`). Plugins implement `ResourceTemplateProviderInterface` (`src/Plugin/ResourceTemplateProviderInterface.php`) with `getResourceType()`, `getUriTemplate()` (e.g. `drupal://entity/{entity_type}/{entity_id}`), `getResources()`, `getResourceContent()`, `checkAccess()`, and `isEnabled()`.

Enablement is driven by the `mcp_server.resource_template_providers` config object (not config entities), with per-entry `id`, `enabled`, and `configuration`. Core ships no admin form for this config — the admin UI companion project owns the form at `/admin/config/services/mcp-server/resource-templates`.

During server build, `McpServerFactory::registerResources()` reads that config, filters for enabled plugins, instantiates each via the manager, and registers resources with the SDK via `$builder->addResourceTemplate()`. Core ships no resource template providers; concrete ones (e.g. the JSON:API content-entity template) live in the examples companion project.
