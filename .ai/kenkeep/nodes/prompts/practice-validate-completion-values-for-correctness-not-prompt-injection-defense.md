---
type: practice
title: 'Validate completion values for correctness, not prompt-injection defense'
description: >-
  Completion-provider validation enforces allowed argument values for data
  integrity; it is not a prompt-injection security control.
tags:
  - prompts
  - security
  - validation
  - completion
kk_schema_version: 3
kk_id: >-
  practice-validate-completion-values-for-correctness-not-prompt-injection-defense
kk_derived_from: []
kk_relates_to:
  - map-prompt-config-handler
  - practice-completion-provider-plugin-contract
kk_depends_on: []
kk_confidence: high
---
When a prompt argument has a completion provider, validate supplied values against the provider's completions before composing the template. That constraint exists for correctness and UX, not because the MCP server is a prompt-injection victim.

A caller supplying free-form argument text is already interacting with their own LLM session; the server is a string templating layer, not an injection target in that threat model.

<!-- kk:related:start -->
# Related

- Related: [map-prompt-config-handler](/prompts/map-prompt-config-handler.md)
- Related: [practice-completion-provider-plugin-contract](/prompts/practice-completion-provider-plugin-contract.md)
<!-- kk:related:end -->
