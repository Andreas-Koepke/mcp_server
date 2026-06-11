---
id: 40
summary: "Fix McpContextLogger placeholder detection so Drupal-native @/%/: messages are not duplicated in logs, and document the decorator's input contract"
created: 2026-05-31
---

# Plan: McpContextLogger placeholder-detection fix

## Original Work Order

> to address these issues

Context: this refers to the open review items on
[MR !9](https://git.drupalcode.org/project/mcp_server/-/merge_requests/9)
("Add PSR-3 context logger decorator to preserve structured log context"),
scoped down during clarification and self-review to the single item that is
actually a defect.

## Plan Clarifications

| Question | Answer |
| --- | --- |
| Which candidate issues are in scope? | Only the native-placeholder duplication bug. |
| Native-placeholder gap: fix detection or document scope? | Both — fix the detection logic *and* document the decorator's intended scope. |
| Backwards compatibility? | None. Module is pre-release; breaking changes are acceptable. |
| Internal-key noise/leak? | **Dropped.** Verified non-bug: the decorator is the outer layer and runs before `LoggerChannel` injects `referer`/`uid`/`ip`/etc., so it never sees those keys. |
| Verbose complex-value toggle (a config flag to gate array/object logging)? | **Dropped (self-review).** No settings flag. Complex array/object context is always logged, as it is today. |

## Executive Summary

`McpContextLogger` decorates `logger.channel.mcp_server` so that PSR-3 context
values supplied by the MCP SDK survive into Drupal's log backends (dblog stores
only context that appears as a placeholder in the message string). The decorator
forces this by appending `key="@mcp_key"` suffixes to the message. The mechanism
is sound and battle-tested for the SDK's PSR-3 `{}`-style messages.

There is one defect. The "already referenced" guard only recognises PSR-3
`{key}` placeholders. The module's own factory logs with Drupal-native
`@message`/`@trace`-style placeholders, so those keys are not detected as
already-referenced and get re-appended. Every factory error/warning is then
rendered with duplicated, malformed context (proven empirically — see
Background).

This plan fixes the placeholder detection to recognise every placeholder style
the message can legitimately use, and documents the decorator's intended input
contract so the defect does not regress. All existing value handling — scalars,
enums, decoded exceptions, and JSON-encoded arrays/objects — is preserved
unchanged; complex values continue to be logged unconditionally.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
| --- | --- | --- |
| "Already referenced" check is `str_contains($message, '{key}')` only | Check recognises PSR-3 `{key}` **and** Drupal `@key`/`%key`/`:key` references | Factory logs use Drupal-native placeholders; the current check misses them and produces duplicate, garbled output |
| Drupal-native log calls (`@message`, `@trace`, …) render the message content twice plus malformed `value="value"` artifacts | Such keys are detected as already-referenced and skipped; no suffix is added | The real placeholder is already preserved by the backend; the suffix is redundant and corrupts the rendered message |
| Decorator's accepted input contract is implicit | Class docblock states the supported placeholder styles and that keys already referenced in either style are skipped | Prevents future "simplification" that reintroduces the defect, and explains the load-bearing message mutation |

### Background

- dblog stores `serialize($message_placeholders)`, where
  `LogMessageParser::parseMessagePlaceholders()` returns only context keys that
  appear in the message as `@`/`%`/`:` placeholders (PSR-3 `{}` is converted to
  `@` first) and whose value is scalar/`Stringable`. Context not referenced in
  the message is discarded. This is the limitation the decorator exists to work
  around (`web/core/lib/Drupal/Core/Logger/LogMessageParser.php`,
  `web/core/modules/dblog/src/Logger/DbLog.php`).
- The decorator wraps the channel as an **outer** layer. `LoggerChannel::log()`
  injects request-scoped keys (`referer`, `uid`, `ip`, `request_uri`,
  `timestamp`) *after* the decorator has run, so those keys never reach the
  decorator. This is why no internal-key skip-set is needed.
- **The defect is proven, not theoretical.** Running the current
  `McpContextLogger` (this branch) through Drupal's real `LogMessageParser` and
  `FormattableMarkup` — the exact classes dblog uses to render — with the
  factory call `'MCP Server build failed: @message | @trace'` and context
  `['@message' => 'Boom', '@trace' => '#0 /x.php(1)']` produces the stored
  message `MCP Server build failed: @message | @trace @message="@mcp_@message"
  @trace="@mcp_@trace"` and the rendered watchdog message:
  `MCP Server build failed: Boom | #0 /x.php(1) Boom="Boom" #0 /x.php(1)="#0 /x.php(1)"`.
  The content is duplicated and the appended suffix degenerates into malformed
  `value="value"` artifacts. The fix must make this render the message once,
  with no suffix.
- The duplication path is observable on `src/McpServerFactory.php` log calls
  (e.g. line 172), which the MR routes through the decorator via
  `mcp_server.context_logger`.

## Architectural Approach

A single small change to the `McpContextLogger` matching logic, plus a docblock
update. No new classes, no new dependencies, no config, no change to the
readable scalar-suffix format or to complex-value handling.

```mermaid
flowchart TD
  A["MCP SDK / McpServerFactory<br/>calls log(level, message, context)"] --> B
  subgraph DEC["McpContextLogger (outer decorator)"]
    B["For each context key"] --> C{"Key already referenced<br/>in message?<br/>{key} OR @key/%key/:key"}
    C -- yes --> D["Skip — backend already preserves it"]
    C -- no --> E{"Value type?"}
    E -- "scalar / Stringable / enum / exception" --> F["Append readable suffix"]
    E -- "array / object" --> G["JSON-encode + truncate, append suffix"]
  end
  F --> J
  G --> J
  D --> J
  J["inner->log() = logger.channel.mcp_server"] --> K["LoggerChannel injects<br/>referer/uid/ip/timestamp"]
  K --> L["dblog / syslog / … store record"]
```

### Component 1: Placeholder-aware "already referenced" detection

**Objective**: Stop the decorator from re-appending context that the message
already references, regardless of placeholder style, so Drupal-native log calls
no longer produce duplicated, garbled output.

The guard that currently checks only `{key}` must also treat a context key as
already-referenced when the key is itself a Drupal placeholder token
(`@…`/`%…`/`:…`) that appears literally in the message. Concretely: a key with
no sigil is matched in PSR-3 form (`{key}`); a key that already carries an
`@`/`%`/`:` sigil is matched by its literal presence in the message. Either match
means the value is already preserved by the backend and the decorator must add
nothing for it.

This keeps the SDK behaviour identical (its keys are sigil-less and not present
as `{key}`, so they are still surfaced) while making factory-style logs
(`@message` in both message and context key) skip cleanly. The empirical
reproduction in Background becomes the regression test: the same input must
render once, with no appended suffix.

### Component 2: Documentation of the input contract

**Objective**: Make the decorator's assumptions explicit so the defect does not
regress and the message mutation is not mistaken for noise.

Extend the class docblock to state: (1) the decorator surfaces context for both
PSR-3 `{key}` and Drupal `@key`/`%key`/`:key` callers and skips keys already
referenced in either style; (2) the `key="@mcp_key"` suffix format is
load-bearing for dblog and must not be removed (already noted, retain/expand).

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Placeholder-detection false positives**: A sigil-bearing key could coincidentally appear as a substring of the message and be wrongly skipped.
    - **Mitigation**: Match against the placeholder token as it would appear in a message; cover the SDK (sigil-less, surfaced) and Drupal (sigil-bearing, skipped) cases with unit tests, including a key whose name is a substring of unrelated text.
</details>

<details>
<summary>Implementation Risks</summary>

- **Regression in SDK surfacing**: Tightening the guard could accidentally suppress the sigil-less SDK keys the decorator must surface.
    - **Mitigation**: Keep the existing `{key}` and scalar/enum/exception/array tests green; the SDK case is sigil-less and must continue to produce suffixes.
</details>

## Success Criteria

### Primary Success Criteria

1. The empirically-reproduced factory call renders a watchdog message containing
   each `@placeholder` exactly once, with no appended `value="value"` suffix.
2. An SDK-style call with sigil-less context keys still surfaces those keys as
   `key="@mcp_key"` suffixes (unchanged behaviour).
3. Scalar, enum, `\Throwable`, and array/object context handling is unchanged;
   complex values are still logged.
4. `phpcs` (Drupal, DrupalPractice), `phpstan`, and the full module test suite
   pass.

## Self Validation

1. Run the decorator unit tests:
   `cd /var/www/html && vendor/bin/phpunit --filter McpContextLoggerTest web/modules/contrib/mcp_server/tests/`
   — confirm the new Drupal-native placeholder-skipping case passes and existing
   cases remain green.
2. Reproduce the Background scenario against the patched class (the same harness
   that proved the defect): feed `'MCP Server build failed: @message | @trace'`
   with `['@message' => 'Boom', '@trace' => '#0 /x.php(1)']` through the decorator
   and then `LogMessageParser` + `FormattableMarkup`; confirm the rendered string
   is `MCP Server build failed: Boom | #0 /x.php(1)` with no suffix.
3. Run `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
   and `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`; confirm
   clean.

## Documentation

- Update the `McpContextLogger` class docblock as described in Component 2.
- No `AGENTS.md` change required: no new architectural surface, dependency, or
  command is introduced.

## Notes

- The readable scalar-suffix format is retained deliberately; it is the proven,
  human-scannable output (`name="create_media" result_type="object"`) and is not
  changed by this plan.
- Two candidate issues were intentionally excluded: the internal-key skip-set (a
  verified non-bug — the decorator runs before `LoggerChannel` injects those
  keys), and a config flag to gate verbose complex-value logging (dropped in
  self-review — complex values are always logged).

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### ✅ Phase 1: Implementation
**Parallel Tasks:**
- ✔️ Task 001: Fix Drupal-native placeholder detection and document input contract

### ✅ Phase 2: Regression test and validation
**Parallel Tasks:**
- ✔️ Task 002: Add Drupal-native placeholder regression test and validate the suite (depends on: 001)

### Post-phase Actions
None.

### Execution Summary
- Total Phases: 2
- Total Tasks: 2

### Dependency Diagram

```mermaid
graph TD
    001[Task 001: Fix placeholder detection + docblock] --> 002[Task 002: Regression test + validation]
```

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-06-01

### Results

The `McpContextLogger` placeholder-detection defect is fixed. The
"already referenced" guard now skips context keys that carry a Drupal
sigil (`@`/`%`/`:`) and appear literally in the message, in addition to
the existing PSR-3 `{key}` check. Factory-style logs using
`@message`/`@trace` placeholders no longer get duplicated, garbled
suffixes. The class docblock documents both supported placeholder
styles and the load-bearing suffix format. A regression test plus a
false-positive guard test lock in the behaviour.

Deliverables:
- `src/Logger/McpContextLogger.php` — sigil-aware guard + docblock
  (commit `07a5a00`).
- `tests/src/Unit/Logger/McpContextLoggerTest.php` — two new tests
  (commit `c7a9c71`).

Validation:
- Logger unit tests: 9 passed, 28 assertions.
- `phpcs` (Drupal, DrupalPractice): clean.
- `phpstan`: no errors.
- Self Validation step 2 (Background reproduction through
  `LogMessageParser` + `FormattableMarkup`): renders
  `MCP Server build failed: Boom | #0 /x.php(1)` once, no suffix.

### Noteworthy Events

The full module test suite has **3 failing tests that are pre-existing
and unrelated** to this plan:
`McpServerFunctionalTest::testEndToEndWorkflows` (HTTP 500),
`McpToolConfigDeriverTest::testDerivatives`, and
`ToolApiRegistrationTest::testToolApiRegistration` (both tool_api
derivative/registration discovery in the `mcp_server_tool_bridge`
submodule). This was verified empirically: reverting the logger source
to its pre-plan parent and re-running these three tests reproduces all
three failures identically. None of them reference `McpContextLogger`
or the `context_logger` service. They fall outside this plan's scope.

### Necessary follow-ups

- Investigate and fix the 3 pre-existing suite failures
  (tool_bridge derivative/registration discovery and the functional
  end-to-end HTTP 500) under a separate issue — they are unrelated to
  the logger work.
