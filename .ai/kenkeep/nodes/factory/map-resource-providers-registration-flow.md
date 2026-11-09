---
type: map
title: 'McpServerFactory::registerResourceProviders() flow'
description: >-
  Factory builds every discovered provider that turns itself on, calls
  getResources(), and registers each URI with a handler that enforces
  checkAccess().
tags:
  - resources
  - factory
  - registration
kk_schema_version: 3
kk_id: map-resource-providers-registration-flow
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
During server build, `McpServerFactory::registerResourceProviders()` walks `ResourceProviderManager::getDefinitions()`, creates each provider with no configuration, skips it unless `isEnabled()` returns TRUE, and registers one concrete resource per entry from `getResources()` via `$builder->addResource()`. Providers turn themselves on through `defaultConfiguration()`, the way tools do; there is no stored list of enabled providers (#3585964). A module that wants a stored switch keeps it in its own config, as mcp_server_tool_bridge does with its tool configurations.

Core ships no resource providers; the examples companion project supplies ready-made ones (e.g. a content-type list provider at `drupal://content-types`).

The handler closure invokes the plugin's `checkAccess()` and throws `Mcp\Exception\ResourceNotFoundException` both when access is denied and when `getResourceContent()` returns `NULL`. Note this is a separate factory method from the resource-template registration path.
