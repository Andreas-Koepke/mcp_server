---
type: practice
title: Session GC piggybacks on system_cron; module adds no hook_cron
description: >-
  Session garbage collection runs via system_cron executing keyvalue.expirable
  GC; the store's gc() is a no-op.
tags:
  - sessions
  - cron
  - gc
kk_schema_version: 3
kk_id: practice-session-gc-via-system-cron
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
Garbage collection for MCP sessions runs automatically through `system_cron()` invoking `keyvalue.expirable` garbage collection. `mcp_server.module` deliberately adds no `hook_cron` of its own.

The store's `gc()` method is a no-op; do not wire additional cron logic for session cleanup.
