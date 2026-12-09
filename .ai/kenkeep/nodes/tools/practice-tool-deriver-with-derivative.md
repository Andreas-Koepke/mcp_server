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
  label: $record_label,
  toolId: $tool_id,
  mcpToolConfigId: $id,
  description: $description,
  inputSchema: $input_schema,
  outputSchema: $output_schema,
  readOnly: !$operation->isModifying(),
  destructive: $is_destructive,
  idempotent: $operation->isIdempotent(),
);
```

The clone preserves the base attribute's class and provider (set by attribute discovery on the base), nulls the `deriver` field on the clone, starts its `publicName` at the derivative's own ID, and otherwise only diverges on the fields the caller passes; a NULL override keeps the base value. `label` is required: the base label names the family of tools, never one derivative, so each derivative names itself, as core's block and local-task derivers do. Every other field a deriver sets per record is overridable, so a deriver never copies the constructor (#3585870). Text read from config goes through `new TranslatableMarkup('@text', ['@text' => $text])` in the deriver so it is never a translation source string. Subsequent reads use typed property access exactly like the base.

Derivative-only fields (`toolId`, `mcpToolConfigId`) carry whatever the plugin's `execute()` needs to dispatch. Core ships no such deriver — the `drupal/tool` bridge companion project is the canonical example.
