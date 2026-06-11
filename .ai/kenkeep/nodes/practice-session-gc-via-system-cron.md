---
schema_version: 2
id: practice-session-gc-via-system-cron
title: Session GC piggybacks on system_cron; module adds no hook_cron
kind: practice
tags:
  - sessions
  - cron
  - gc
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Session garbage collection runs via system_cron executing keyvalue.expirable
  GC; the store's gc() is a no-op.
---
Garbage collection for MCP sessions runs automatically through `system_cron()` invoking `keyvalue.expirable` garbage collection. `mcp_server.module` deliberately adds no `hook_cron` of its own.

The store's `gc()` method is a no-op; do not wire additional cron logic for session cleanup.
