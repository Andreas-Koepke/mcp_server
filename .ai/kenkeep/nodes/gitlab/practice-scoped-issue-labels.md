---
type: practice
title: Apply exactly one scoped label per scope on issues
description: >-
  Drupal.org migrated metadata to GitLab scoped labels; transition issues with
  glab issue edit --label/--unlabel.
tags:
  - gitlab
  - workflow
  - labels
  - issues
kk_schema_version: 3
kk_id: practice-scoped-issue-labels
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Drupal.org migrated issue metadata from dedicated fields to GitLab scoped labels. Each issue should carry exactly one label per scope (`category::`, `priority::`, `state::`, version) when the scope applies. Use `glab issue edit <id> --label "<label>" --unlabel "<old-label>"` to transition state.

Scopes in use:

- **`category::`** — `bug`, `feature`, `plan`, `support`, `task`.
- **`priority::`** — `critical`, `major`, `normal`, `minor`.
- **`state::`** — `accepted`, `needsWork`, `needsReview`, `rtbc`, `fixed`, `closed`, `postponed`, `toBePorted`.
- **`why::`** (closure reason) — `duplicate`, `needsInfo`, `cannotReproduce`.
- **Version** — `v1.x-dev`, `v2.x-dev`.

Needs Work / Needs Review are signalled primarily by the MR's draft vs. ready state, not by labels. Apply `state::needsWork` or `state::needsReview` only when discussion has stalled outside the MR. Apply `state::rtbc` once the MR has required approvals. Set `state::fixed` when the MR merges; the issue auto-closes if the MR description uses `Closes #<id>`.
