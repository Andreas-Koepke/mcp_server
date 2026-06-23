---
schema_version: 2
id: practice-session-ttl-not-configurable
title: Session TTL inherits SharedTempStoreFactory default; decorate to change
kind: practice
tags:
  - sessions
  - ttl
  - configuration
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Session TTL is the SharedTempStoreFactory default (1 week on Drupal 11.x) and
  is not module-configurable.
---
Session TTL is whatever `SharedTempStoreFactory` defaults to (1 week on Drupal 11.x). The module exposes no configuration to change this window.

Sites that need a different TTL must decorate the `tempstore.shared` service rather than expecting a module setting.
