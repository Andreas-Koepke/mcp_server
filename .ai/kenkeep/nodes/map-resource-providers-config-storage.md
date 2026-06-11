---
schema_version: 2
id: map-resource-providers-config-storage
title: mcp_server.resource_providers config object
kind: map
tags:
  - resources
  - config
  - storage
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Concrete-URI providers are listed in mcp_server.resource_providers (distinct
  from resource_template_providers), each with id/enabled/configuration.
---
Resource providers are configured via the `mcp_server.resource_providers` config object — distinct from `mcp_server.resource_template_providers` used for templates. Each entry has `id`, `enabled`, and `configuration`.

Core ships no admin form for this config; the admin UI companion project provides a settings form at `/admin/config/services/mcp-server/resources`. Core also ships no resource providers; the examples companion project supplies ready-made ones (e.g. a content-type list provider at `drupal://content-types`).
