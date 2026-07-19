---
type: map
title: mcp_server companion projects
description: >-
  Optional functionality ships as separate projects: Admin UI, Tool API bridge,
  OAuth2, Examples.
tags:
  - companions
  - architecture
  - scope
kk_schema_version: 3
kk_id: map-companion-projects
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Optional functionality ships outside core as separate companion projects:

- **Admin UI** — prompt CRUD forms, resource plugin settings, server settings pages.
- **Tool API bridge** — exposes any `drupal/tool` tool as an MCP tool. Core has no dependency on `drupal/tool`.
- **OAuth2** — OAuth2 authentication and scope-based authorization.
- **Examples** — example resource template and completion provider plugins.

Features that require Drupal subsystems beyond the protocol runtime belong in one of these (or a new) companion project, not in `mcp_server` core.
