---
type: practice
title: Session TTL inherits SharedTempStoreFactory default; decorate to change
description: >-
  Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and
  is not module-configurable.
tags:
  - sessions
  - ttl
  - configuration
kk_schema_version: 3
kk_id: practice-session-ttl-not-configurable
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Session TTL is whatever `SharedTempStoreFactory` defaults to (1 week on Drupal 11.x). The module exposes no configuration to change this window.

Sites that need a different TTL must decorate the `tempstore.shared` service rather than expecting a module setting.
