---
type: practice
title: Reject invalid completion values with PromptGetException
description: >-
  PromptConfigHandler throws PromptGetException when a provider-backed value is
  not in getCompletions(); GetPromptHandler surfaces it as JSON-RPC -32603.
tags:
  - prompts
  - validation
  - sdk
  - errors
kk_schema_version: 3
kk_id: practice-reject-invalid-completion-values-with-promptgetexception
kk_derived_from: []
kk_relates_to:
  - map-prompt-config-handler
kk_depends_on: []
kk_confidence: high
---
For arguments with a completion provider, `PromptConfigHandler` validates before substitution that the supplied value is an exact member of `provider->getCompletions($value)`. Arguments without a provider remain free-form.

Throw `PromptGetException` for mismatches so the message reaches the client. The SDK `GetPromptHandler` maps `PromptGetException` to internal error (`-32603`), not invalid params (`-32602`), unless vendor handling changes.

<!-- kk:related:start -->
# Related

- Related: [map-prompt-config-handler](/prompts/map-prompt-config-handler.md)
<!-- kk:related:end -->
