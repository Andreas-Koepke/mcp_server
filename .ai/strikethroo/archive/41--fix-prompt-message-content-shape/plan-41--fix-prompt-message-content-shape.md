---
id: 41
summary: "Fix configured prompt messages to use one MCP content block per message"
created: 2026-06-25
---

# Plan: Fix Prompt Message Content Shape

## Original Work Order

> Got it! We will need to update `mcp_server_ui` at unison, as well. This will happen in a follow up.
>
> /st-create-plan to fix this issue. Include the fix to single-content messages per role. Also figure out how to respond to the SDK from our Drupal module when multiple mesages (different roles) are involved.

## Executive Summary

This plan fixes configured MCP prompts so `mcp_server` emits prompt messages
that match the MCP schema and the PHP SDK formatter contract. The module should
store each prompt message with exactly one typed content block, then return a
sequence of role/content messages to the SDK. Multiple prompt messages remain
fully supported, including alternating `user` and `assistant` roles.

The approach aligns Drupal configuration with MCP instead of adapting around an
incorrect local shape. Because the module is unreleased, the plan intentionally
does not include backwards-compatibility shims or config migrations. The
companion `mcp_server_ui` update is called out as a required follow-up so the
UI writes the same single-content message shape.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
| --- | --- | --- |
| `McpPromptConfig` stores each message as `{role, content: [typed content, ...]}`. | `McpPromptConfig` stores each message as `{role, content: typed content}`. | MCP `PromptMessage.content` is one `ContentBlock`, not a list. |
| `PromptConfigHandler` returns stored message arrays verbatim. | `PromptConfigHandler` returns SDK-compatible prompt messages with one content block each. | The PHP SDK formatter currently JSON-encodes the list fallback, causing clients to see raw JSON. |
| Multiple content blocks can be represented inside one Drupal message. | Multiple pieces are represented as multiple prompt messages, each preserving its role. | MCP supports multiple prompt messages through `GetPromptResult.messages[]`. |
| The behavior for alternating roles is implicit. | Alternating `user` and `assistant` messages are returned as an ordered message list to the SDK. | Clients and model APIs consume prompt results as ordered conversations. |
| `mcp_server_ui` still needs to be updated to write the new shape. | Core declares the required shape and tests it; UI follow-up updates form/storage behavior in unison. | The companion project owns prompt CRUD and must stop writing list-shaped content. |

### Background

The MCP specification defines prompt results as `messages: PromptMessage[]`.
Each `PromptMessage` has a `role` and a single `content` block. Tool results
use `content: ContentBlock[]`, but prompt messages do not. The current module
borrowed a multi-content model for prompt message content, which does not match
the prompt schema.

The PHP MCP SDK mirrors the protocol contract. Its prompt formatter accepts a
single string, content object, or typed content array for each message. When it
receives a list of typed content arrays, there is no top-level `type`, so it
falls back to pretty-printed JSON text. That is why clients such as VS Code
with GitHub Copilot render the message content as a JSON array.

Backwards compatibility is not required. The project policy says this module is
still unreleased and must not add BC layers or migrations.

## Architectural Approach

### Config Entity Shape

**Objective**: Align stored prompt configuration with MCP `PromptMessage`.

Change the prompt message data model so each message has one `content` typed
block instead of a list. The supported typed content remains the same:
`text`, `image`, `audio`, and `resource`. The structural change is only the
cardinality of `content`.

The entity validation should reject list-shaped `content` and validate the
single typed block directly. The PHPDoc and comments on `McpPromptConfig`
should describe `content` as a typed block, not an array of items. Test
fixtures should use the new shape.

### SDK Response Shape

**Objective**: Return ordered, SDK-compatible prompt messages for any role
sequence.

The handler should return an ordered array of messages where every item has
`role` and a single typed `content` block. For a multi-message prompt, including
one with different roles, the Drupal module should not group by role and should
not concatenate the prompt into one message. It should preserve the configured
order:

```mermaid
flowchart LR
  A[McpPromptConfig messages] --> B[PromptConfigHandler get]
  B --> C[Ordered array of role/content messages]
  C --> D[SDK PromptResultFormatter]
  D --> E[GetPromptResult messages array]
  E --> F[MCP client conversation input]
```

This means a configured sequence such as `user`, `assistant`, `user` is sent to
the SDK as three prompt messages in that same order. Each message has exactly
one content block. The SDK can then serialize the result as MCP
`GetPromptResult.messages[]` without JSON fallback.

### Multiple Content Reconciliation

**Objective**: Remove the need for prompt message content lists.

Because the module is pre-release, the core model should not keep a legacy
adapter that accepts both shapes. Any prompt that needs multiple pieces should
represent those pieces as multiple messages. Adjacent text content that authors
want to behave as one message can be authored as one text block before it
reaches core.

This keeps core strict and predictable. It also gives `mcp_server_ui` a clear
target for the follow-up: the UI should edit a list of prompt messages, and each
message row should contain one typed content block.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Incorrect role handling for multi-message prompts**: An implementation could
  accidentally group messages by role or collapse them into one text response.
    - **Mitigation**: Test an alternating role sequence and assert the MCP
      response preserves message order, roles, and typed content.
- **Prompt content confused with tool result content**: Tool results allow
  `ContentBlock[]`, while prompt messages do not.
    - **Mitigation**: Keep the change scoped to `McpPromptConfig` and
      `PromptConfigHandler`; do not alter tool result handling.

</details>

<details>
<summary>Implementation Risks</summary>

- **Companion UI writes the old shape**: `mcp_server_ui` may continue saving
  list-shaped content until its follow-up lands.
    - **Mitigation**: Document the new core shape in this plan and update core
      fixtures/tests so the UI follow-up has an unambiguous contract.
- **Existing local config breaks after the shape change**: Local development
  config using the old list shape will fail validation.
    - **Mitigation**: Do not add a migration or BC layer; update repository
      fixtures and active test config to the new unreleased shape.

</details>

## Success Criteria

### Primary Success Criteria

1. `McpPromptConfig` represents each prompt message as one role plus one typed
   content block.
2. Config validation rejects prompt messages whose `content` is a list of
   content blocks.
3. `PromptConfigHandler` returns SDK-compatible ordered messages for single and
   multi-message prompts.
4. A prompt with alternating `user` and `assistant` messages is serialized as
   multiple MCP prompt messages with roles and order preserved.
5. MCP clients receive typed content directly instead of a pretty-printed JSON
   text fallback.
6. Tests cover the new single-content shape and a multi-message prompt with
   different roles.

## Self Validation

After implementation, validate the behavior against the running Drupal module:

1. Inspect the installed test prompt config YAML and confirm each message has
   `content.type` directly under `content`, with no list marker under
   `content`.
2. Run PHPUnit for the prompt-related functional coverage:
   `cd /var/www/html && vendor/bin/phpunit --filter McpServerFunctionalTest web/modules/contrib/mcp_server/`.
3. Send a `prompts/get` MCP JSON-RPC request for a test prompt with alternating
   roles and confirm the JSON response contains `result.messages` with multiple
   entries, each entry has a scalar `role`, and each `content` has a top-level
   `type`.
4. Confirm no response message renders a JSON array string in `content.text`
   when the configured content is already typed text.

## Documentation

Update developer-facing comments and PHPDoc around `McpPromptConfig` and
`PromptConfigHandler` so future changes use MCP's single-content prompt message
model. If the module has config schema documentation for prompt messages,
update it to describe `content` as one typed block.

Create or update a note for the `mcp_server_ui` follow-up explaining that the
UI must write one typed content block per prompt message and represent multiple
pieces as multiple messages.

No `AGENTS.md` update is expected; the existing project instructions already
cover the relevant no-BC and no-runtime-code-generation constraints.

## Resource Requirements

### Development Skills

Drupal config entity development, Drupal test fixtures, MCP prompt schema
knowledge, and PHP MCP SDK formatter behavior.

### Technical Infrastructure

Local Drupal checkout, Composer dependencies under `/var/www/html/vendor`, the
PHP MCP SDK already used by the module, PHPUnit, and an MCP JSON-RPC client
path such as curl or the existing functional test helper.

## Integration Strategy

This plan changes the core `mcp_server` contract for configured prompts. The
companion `mcp_server_ui` project must be updated in a follow-up so prompt CRUD
forms save the new shape and do not produce list-shaped `content`. Core should
not add UI code; prompt CRUD remains in the companion project.

## Notes

The fix should not use `eval()` or runtime code-string generation. The fix
should not include backwards-compatibility layers or migrations.

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### Dependency Diagram

```mermaid
graph TD
    001[Task 001: Single-content prompt config contract] --> 002[Task 002: SDK-compatible prompt message responses]
```

### ✅ Phase 1: Prompt Config Contract
**Parallel Tasks:**
- ✔️ Task 001: Single-content prompt config contract

### ✅ Phase 2: Prompt Response Shape
**Parallel Tasks:**
- ✔️ Task 002: SDK-compatible prompt message responses (depends on: 001)

### Post-phase Actions

Run the configured `POST_PHASE.md` hook after each phase. Do not proceed from
Phase 1 until the prompt config contract edits are verified. Do not proceed
from Phase 2 until the functional prompt response coverage is verified.

### Execution Summary
- Total Phases: 2
- Total Tasks: 2

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-06-25

### Results
Configured prompt messages now use one typed content block per role/content
message. Validation rejects the old list-shaped message content, prompt test
fixtures use `content.type` directly, and functional coverage proves
`prompts/get` returns ordered `user`, `assistant`, `user` messages with typed
text content instead of JSON-array text fallback.

### Noteworthy Events
Tasks and the execution blueprint were generated automatically because plan 41
did not yet have task files. The configured full PHPCS command recursed into
ignored `.opencode/node_modules`; validation used the same standards while
excluding that ignored dependency tree. Full PHPUnit exposed an existing
resource provider schema gap for test-only configuration keys, which was fixed
so the full suite passes.

### Necessary follow-ups
Update `mcp_server_ui` so its prompt CRUD form writes one typed content block
per prompt message and represents multiple pieces as multiple messages.
