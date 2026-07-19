---
type: practice
title: Use GitLab-native cross-reference syntax in this project
description: >-
  Use #123 / !45 inside the project; full URLs across hosts; never the legacy
  [#123] form in GitLab.
tags:
  - gitlab
  - conventions
  - references
kk_schema_version: 3
kk_id: practice-cross-reference-syntax
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
- Inside this GitLab project: `#123` for issues, `!45` for MRs.
- From Drupal.org to GitLab (or vice versa): use the full URL.
- The legacy `[#123]` syntax only resolves on Drupal.org pages; do not use it in GitLab issues, MRs, or commit messages.
