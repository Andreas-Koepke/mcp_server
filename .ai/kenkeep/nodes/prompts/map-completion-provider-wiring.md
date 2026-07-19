---
type: map
title: How completion providers reach the SDK at registration
description: >-
  McpServerFactory resolves completion_providers declarations and wires them
  into Builder::add() and PromptConfigHandler for the same argument or URI
  variable.
tags:
  - prompts
  - resources
  - completion
  - registration
kk_schema_version: 3
kk_id: map-completion-provider-wiring
kk_derived_from: []
kk_relates_to:
  - practice-completion-provider-plugin-contract
  - map-prompt-config-handler
  - map-resource-template-provider-plugin-surface
kk_depends_on: []
kk_confidence: high
---
Prompt arguments on `McpPromptConfig` and URI variables on resource templates declare completion providers as `{plugin_id, configuration}` pairs.

During registration, `McpServerFactory` resolves those declarations through `ArgumentCompletionProviderManager`, adapts each plugin to the SDK `ProviderInterface`, and chains multiples when configured. The resulting map is passed to `Builder::add()` for the SDK completion endpoint and into `PromptConfigHandler` so `prompts/get` validates against the same allowed values before composing templates.

For resource templates, each `ResourceTemplateProviderInterface` plugin declares URI-variable providers via `getCompletionProviders(string $uri_template)`. During resource registration, `McpServerFactory::registerPluginResources()` resolves those declarations per template URI and passes the resulting map as the third `Builder::add()` argument.

This is the integration point between Drupal completion provider plugins and the SDK; the SDK does not know about the plugin manager directly.

<!-- kk:related:start -->
# Related

- Related: [practice-completion-provider-plugin-contract](/prompts/practice-completion-provider-plugin-contract.md)
- Related: [map-prompt-config-handler](/prompts/map-prompt-config-handler.md)
- Related: [map-resource-template-provider-plugin-surface](/resources/map-resource-template-provider-plugin-surface.md)
<!-- kk:related:end -->
