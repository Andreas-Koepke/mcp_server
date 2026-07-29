---
type: map
title: 'Platform requirements: Drupal 10/11, PHP 8.3+, Drush 12+'
description: >-
  Runs on Drupal 10.x or 11.x with PHP 8.3+; Drush 12+ is needed only for the
  STDIO transport.
tags:
  - requirements
  - php
  - drupal
  - drush
  - install
kk_schema_version: 3
kk_id: map-platform-requirements
kk_derived_from: []
kk_relates_to:
  - map-mcp-server-core-scope
kk_depends_on: []
kk_confidence: medium
---
The module targets Drupal 10.x or 11.x (`core_version_requirement: ^10 || ^11`) on PHP 8.3 or higher, installed via Composer. Drush 12.x or higher is required only for the STDIO transport (`drush mcp:server`); the HTTP transport does not need Drush.

The Composer floor is separate from the module-dependency boundary described in [[map-mcp-server-core-scope]] — that node covers *which* packages core may require, this one covers the versions they are pinned to.

When changing this, keep `README.md`, `mcp_server.info.yml`, and `composer.json` in agreement; they are three independent declarations of the same floor.
