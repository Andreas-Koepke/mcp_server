---
type: practice
title: Never use eval() or generate code strings at runtime
description: >-
  Integration with mcp/sdk (or anything else) must not rely on eval() or runtime
  string-to-code generation.
tags:
  - security
  - mcp-sdk
  - policy
kk_schema_version: 3
kk_id: practice-no-eval-or-runtime-code-strings
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
**CRITICAL**: NEVER use `eval()` or have the code generate strings with code during runtime in order to integrate with `mcp/sdk` or for any other purpose.

This is an absolute prohibition — not a guideline. Find a different integration approach (attributes, plugins, definitions, dispatchers) rather than synthesizing code.
