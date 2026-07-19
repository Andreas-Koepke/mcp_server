---
type: map
title: 'McpServerFactory::registerResourceProviders() flow'
description: >-
  Factory reads config, filters enabled plugins, calls getResources(), and
  registers each URI with a handler that enforces checkAccess().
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
During server build, `McpServerFactory::registerResourceProviders()` reads `mcp_server.resource_providers`, filters for enabled plugins, instantiates each via `ResourceProviderManager`, and registers one concrete resource per entry from `getResources()` via `$builder->addResource()`.

The handler closure invokes the plugin's `checkAccess()` and throws `Drupal\mcp_server\Exception\McpAuthorizationDeniedException` when access is denied, or `\RuntimeException` when `getResourceContent()` returns `NULL`. Note this is a separate factory method from the resource-template registration path.
