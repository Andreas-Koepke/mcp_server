---
type: practice
title: Do not add backwards compatibility layers or migrations
description: >-
  Module is in active development and unreleased; solutions must not include BC
  shims or upgrade migrations.
tags:
  - policy
  - release
  - compatibility
kk_schema_version: 3
kk_id: practice-no-bc-layers-pre-release
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
**CRITICAL**: this module is still in active development and has not been released yet. Do not add any backwards compatibility layers, or migrations, in any of your solutions.

This applies to all changes — refactors, API renames, config schema changes, plugin signature changes. Treat the current branch as a moving target until the first release.
