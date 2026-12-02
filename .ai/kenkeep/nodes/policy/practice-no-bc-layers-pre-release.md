---
type: practice
title: Beta ships config update hooks but no code or API compatibility layers
description: >-
  2.x is in beta: a change that alters shipped config or its schema must carry
  a post_update hook for existing sites; code and API changes carry no BC
  shims, deprecations, or migrations.
tags:
  - policy
  - release
  - compatibility
kk_schema_version: 3
kk_id: practice-no-bc-layers-pre-release
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-settings-config
kk_depends_on: []
kk_confidence: high
---
**CRITICAL**: 2.x is in beta (2.0.0-beta3 is tagged). Beta sites get a config upgrade path and nothing else.

- **Config: provide migrations.** A change that renames, moves, or removes shipped config, or adds config a fresh install gets from `config/install`, must ship a `hook_post_update_NAME()` in `mcp_server.post_update.php` that brings an existing site to the same state. `config/install` is not applied on update, so without the hook an updated site silently diverges from a fresh one. Example: `mcp_server_post_update_create_default_server()` — see [[map-mcp-server-settings-config]].
- **Code and API: no guarantees.** Do not add backwards compatibility layers, deprecation shims, or migration code for refactors, API renames, plugin signature changes, or service changes. Treat the code as a moving target until the first stable release.
