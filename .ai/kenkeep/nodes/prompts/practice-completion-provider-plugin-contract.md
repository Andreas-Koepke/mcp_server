---
type: practice
title: ArgumentCompletionProvider plugins for prompt and resource arguments
description: >-
  ArgumentCompletionProvider plugins implement getCompletions() and are
  configurable; one plugin pool serves prompts and resources.
tags:
  - prompts
  - resources
  - completion
  - plugins
kk_schema_version: 3
kk_id: practice-completion-provider-plugin-contract
kk_derived_from: []
kk_relates_to:
  - map-completion-provider-wiring
  - map-resource-template-provider-plugin-surface
kk_depends_on: []
kk_confidence: high
---
Completion providers are a single Drupal plugin type shared by prompt arguments and resource template URI variables. They are discovered via the `#[ArgumentCompletionProvider]` attribute and managed by `ArgumentCompletionProviderManager` (`plugin.manager.mcp_server.argument_completion_provider`).

Each plugin implements `ArgumentCompletionProviderInterface::getCompletions(string $current_value, array $configuration): array` and also extends `ConfigurableInterface` and `PluginFormInterface` so its configuration can be edited in admin forms.

Declaration hosts stay separate: prompt arguments reference providers from `McpPromptConfig` entity fields; resource templates declare providers via `ResourceTemplateProviderInterface::getCompletionProviders(string $uri_template)`. Both store `{plugin_id, configuration}` references into the same provider pool.

Providers are referenced explicitly by plugin ID—there is no runtime scan that asks plugins whether they apply. Multiple providers for one slot are chained, not auto-selected.

Core mcp_server ships no completion providers. Ready-made ones live in the examples companion project; custom modules add their own by declaring a plugin with the attribute.

<!-- kk:related:start -->
# Related

- Related: [map-completion-provider-wiring](/prompts/map-completion-provider-wiring.md)
- Related: [map-resource-template-provider-plugin-surface](/resources/map-resource-template-provider-plugin-surface.md)
<!-- kk:related:end -->
