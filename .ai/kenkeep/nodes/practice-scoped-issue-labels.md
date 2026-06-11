---
schema_version: 2
id: practice-scoped-issue-labels
title: Apply exactly one scoped label per scope on issues
kind: practice
tags:
  - gitlab
  - workflow
  - labels
  - issues
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Drupal.org migrated metadata to GitLab scoped labels; transition issues with
  glab issue edit --label/--unlabel.
---
Drupal.org migrated issue metadata from dedicated fields to GitLab scoped labels. Each issue should carry exactly one label per scope (`category::`, `priority::`, `state::`, version) when the scope applies. Use `glab issue edit <id> --label "<label>" --unlabel "<old-label>"` to transition state.

Scopes in use:

- **`category::`** — `bug`, `feature`, `plan`, `support`, `task`.
- **`priority::`** — `critical`, `major`, `normal`, `minor`.
- **`state::`** — `accepted`, `needsWork`, `needsReview`, `rtbc`, `fixed`, `closed`, `postponed`, `toBePorted`.
- **`why::`** (closure reason) — `duplicate`, `needsInfo`, `cannotReproduce`.
- **Version** — `v1.x-dev`, `v2.x-dev`.

Needs Work / Needs Review are signalled primarily by the MR's draft vs. ready state, not by labels. Apply `state::needsWork` or `state::needsReview` only when discussion has stalled outside the MR. Apply `state::rtbc` once the MR has required approvals. Set `state::fixed` when the MR merges; the issue auto-closes if the MR description uses `Closes #<id>`.
