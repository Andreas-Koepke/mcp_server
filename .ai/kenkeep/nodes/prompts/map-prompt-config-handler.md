---
type: map
title: PromptConfigHandler bridges config entities to SDK prompts
description: >-
  PromptConfigHandler substitutes {{ name }} tokens, validates provider-backed
  arguments, and returns composed messages; the MCP SDK does not interpolate
  templates.
tags:
  - prompts
  - handler
  - sdk
  - substitution
  - validation
kk_schema_version: 3
kk_id: map-prompt-config-handler
kk_derived_from: []
kk_relates_to:
  - map-completion-provider-wiring
  - map-prompt-registration-flow
kk_depends_on: []
kk_confidence: high
---
Each enabled prompt is paired with a `PromptConfigHandler` at `src/Capability/Handler/PromptConfigHandler.php`, which implements `Mcp\Server\Handler\PromptHandlerInterface`.

The MCP SDK registers config-backed prompts with a closure that calls `PromptConfigHandler::get()` and formats the returned array. The SDK does not perform `{{ name }}` placeholder substitution—that exists only for reflection-based handlers whose PHP code interpolates arguments. Because `McpPromptConfig` stores message templates as data, substitution happens inside the handler: it recursively replaces `{{ token }}` placeholders on string leaves before messages reach the SDK formatter.

At get() time the handler validates provider-backed arguments (values must be exact members of the provider's completions) and then composes messages. Arguments without a completion provider accept free-form text. `McpServerFactory` passes the same completion-provider map into the handler and into `Builder::add()`, keyed by argument machine name.

<!-- kk:related:start -->
# Related

- Related: [map-completion-provider-wiring](/prompts/map-completion-provider-wiring.md)
- Related: [map-prompt-registration-flow](/prompts/map-prompt-registration-flow.md)
<!-- kk:related:end -->
