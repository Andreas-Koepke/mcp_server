---
schema_version: 2
id: map-resource-providers-registration-flow
title: 'McpServerFactory::registerResourceProviders() flow'
kind: map
tags:
  - resources
  - factory
  - registration
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Factory reads config, filters enabled plugins, calls getResources(), and
  registers each URI with a handler that enforces checkAccess().
---
During server build, `McpServerFactory::registerResourceProviders()` reads `mcp_server.resource_providers`, filters for enabled plugins, instantiates each via `ResourceProviderManager`, and registers one concrete resource per entry from `getResources()` via `$builder->addResource()`.

The handler closure invokes the plugin's `checkAccess()` and throws `Drupal\mcp_server\Exception\McpAuthorizationDeniedException` when access is denied, or `\RuntimeException` when `getResourceContent()` returns `NULL`. Note this is a separate factory method from the resource-template registration path.
