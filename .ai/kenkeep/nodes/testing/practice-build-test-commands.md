---
type: practice
title: 'Run tests, lint, and static analysis from the Drupal docroot'
description: >-
  Standard commands all run from /var/www/html and point vendor tools at the
  module path.
tags:
  - tooling
  - testing
  - workflow
kk_schema_version: 3
kk_id: practice-build-test-commands
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
All quality tooling runs from the Drupal root (`/var/www/html`) against the module path:

- **Run all tests**: `vendor/bin/phpunit web/modules/contrib/mcp_server/` — PHPUnit recurses the whole module.
- **Run single test**: `vendor/bin/phpunit --filter TestClassName web/modules/contrib/mcp_server/`
- **Lint**: `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
- **Static analysis**: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- **Clear cache**: `vendor/bin/drush cache:rebuild`
