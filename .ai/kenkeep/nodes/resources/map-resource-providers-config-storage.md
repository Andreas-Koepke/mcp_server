---
type: map
title: mcp_server.resource_providers config object
description: >-
  Concrete-URI providers are listed in mcp_server.resource_providers (distinct
  from resource_template_providers), each with id/enabled/configuration.
tags:
  - resources
  - config
  - storage
kk_schema_version: 3
kk_id: map-resource-providers-config-storage
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Resource providers are configured via the `mcp_server.resource_providers` config object — distinct from `mcp_server.resource_template_providers` used for templates. Each entry has `id`, `enabled`, and `configuration`.

Core ships no admin form for this config; the admin UI companion project provides a settings form at `/admin/config/services/mcp-server/resources`. Core also ships no resource providers; the examples companion project supplies ready-made ones (e.g. a content-type list provider at `drupal://content-types`).
