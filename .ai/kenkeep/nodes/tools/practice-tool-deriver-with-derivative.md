---
type: practice
title: Derivers clone the base ToolDefinition via withDerivative()
description: >-
  Derivers call $base->withDerivative(...) to emit per-record clones that
  preserve class/provider and only diverge on overridden fields.
tags:
  - tools
  - derivers
  - tool-definition
kk_schema_version: 3
kk_id: practice-tool-deriver-with-derivative
kk_derived_from: []
kk_relates_to: []
kk_depends_on: []
kk_confidence: high
---
A `#[Tool]` plugin that declares a `deriver` lets that deriver emit one derivative per backing record by calling `$base->withDerivative(...)`. Typical call shape:

```php
$base->withDerivative(
  derivativeId: $id,
  toolId: $tool_id,
  mcpToolConfigId: $id,
  description: $description,
  inputSchema: $schema,
  destructive: $is_destructive,
);
```

The clone preserves the base attribute's class and provider (set by attribute discovery on the base), nulls the `deriver` field on the clone, and only diverges on the derivative-specific fields the caller passes. Subsequent reads use typed property access exactly like the base.

Derivative-only fields (`toolId`, `mcpToolConfigId`) carry whatever the plugin's `execute()` needs to dispatch. Core ships no such deriver — the `drupal/tool` bridge companion project is the canonical example.
