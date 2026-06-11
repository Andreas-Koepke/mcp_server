---
schema_version: 2
id: practice-no-eval-or-runtime-code-strings
title: Never use eval() or generate code strings at runtime
kind: practice
tags:
  - security
  - mcp-sdk
  - policy
derived_from: []
relates_to: []
depends_on: []
confidence: high
summary: >-
  Integration with mcp/sdk (or anything else) must not rely on eval() or runtime
  string-to-code generation.
---
**CRITICAL**: NEVER use `eval()` or have the code generate strings with code during runtime in order to integrate with `mcp/sdk` or for any other purpose.

This is an absolute prohibition — not a guideline. Find a different integration approach (attributes, plugins, definitions, dispatchers) rather than synthesizing code.
