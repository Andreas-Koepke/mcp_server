---
schema_version: 2
id: practice-no-bc-layers-pre-release
title: Do not add backwards compatibility layers or migrations
kind: practice
tags:
  - policy
  - release
  - compatibility
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Module is in active development and unreleased; solutions must not include BC
  shims or upgrade migrations.
---
**CRITICAL**: this module is still in active development and has not been released yet. Do not add any backwards compatibility layers, or migrations, in any of your solutions.

This applies to all changes — refactors, API renames, config schema changes, plugin signature changes. Treat the current branch as a moving target until the first release.
