---
schema_version: 2
id: practice-cross-reference-syntax
title: Use GitLab-native cross-reference syntax in this project
kind: practice
tags:
  - gitlab
  - conventions
  - references
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Use #123 / !45 inside the project; full URLs across hosts; never the legacy
  [#123] form in GitLab.
---
- Inside this GitLab project: `#123` for issues, `!45` for MRs.
- From Drupal.org to GitLab (or vice versa): use the full URL.
- The legacy `[#123]` syntax only resolves on Drupal.org pages; do not use it in GitLab issues, MRs, or commit messages.
