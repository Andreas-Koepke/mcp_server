---
type: practice
title: ToolDefinition exposes deriver via getDeriver() for typed discovery
description: >-
  The `deriver` field is private and exposed through getDeriver()/setDeriver()
  so DerivativeDiscoveryDecorator sees the typed definition correctly.
tags:
  - tools
  - derivers
  - plugin-definition
kk_schema_version: 3
kk_id: practice-tool-definition-deriver-getter
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
On `ToolDefinition`, the `deriver` field is stored as a private property and exposed through `getDeriver()` / `setDeriver()`. This is required so Drupal's `DerivativeDiscoveryDecorator` recognises the typed definition as a `DerivablePluginDefinitionInterface` and follows the typed path, instead of falling back to its array-cast fallback path.

When authoring a typed plugin definition that participates in deriver discovery, mirror this getter/setter shape rather than exposing the deriver as a public property.
