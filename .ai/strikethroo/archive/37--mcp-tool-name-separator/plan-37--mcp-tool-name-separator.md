---
id: 37
summary: "Replace Drupal's hardcoded `:` derivative separator with `.` across all mcp_server plugin managers, so derivative plugin IDs are valid MCP wire names without any boundary translation."
created: 2026-04-19
---

# Plan: MCP-Compatible Derivative Plugin Separator

## Original Work Order

> I got this error when enabling the mcp_server_examples module, I think the spec does not allow `:` in the name and our derived name uses it. Let's fix it.
>
> ```
> [warning] Tool name "content_lookup:content_lookup" is invalid. Tool names should only contain letters (a-z, A-Z), numbers, dots, hyphens, underscores, and forward slashes.
> [warning] Tool name "echo:echo" is invalid. …
> ```

## Plan Clarifications

| Question | Answer |
| --- | --- |
| Does this plan still fix the base-class composite name `pluginId:toolId`? | No. Plan 38 (`drop-multi-tool-support`) deletes the entire base-class composite-name machinery (`getRegistrations()`, `parseToolId()`, `getAllTools()`, `getTool()`). Patching the separator there would be discarded code. The `echo:echo` warning persists between plan 37 merging and plan 38 merging, then disappears entirely. |
| Which character replaces `:` in derivative plugin IDs? | Dot (`.`) — accepted by `Mcp\Capability\Validator\NameValidator` and consistent with the MCP spec name charset. |
| Which plugin managers does this apply to? | All `mcp_server`-owned managers: `ToolPluginManager`, `ResourceProviderManager`, `ResourceTemplateProviderManager`, `NotificationProviderManager`, `PromptArgumentCompletionProviderManager`. The change is uniform so any deriver attached to any `mcp_server` plugin produces valid MCP names. |
| Is overriding `PluginBase::DERIVATIVE_SEPARATOR` enough? | No. That constant is consulted only by `PluginBase::getBaseId()`/`getDerivativeId()` (introspection). The actual encoding lives in `DerivativeDiscoveryDecorator::encodePluginId()`/`decodePluginId()` which **hardcode** the literal `:` and do not read the constant. To change the encoded plugin ID we must replace the decorator. |
| AGENTS.md says no BC layers — confirm? | Confirmed. Pre-release. Existing dev installs need a single `drush cache:rebuild` after deploy; no migrations. |

## Executive Summary

Drupal's plugin discovery encodes derivative plugin IDs as `"$base_plugin_id:$derivative_id"`. The `:` literal is hardcoded in `DerivativeDiscoveryDecorator::encodePluginId()` and `decodePluginId()` (`web/core/lib/Drupal/Component/Plugin/Discovery/DerivativeDiscoveryDecorator.php:136-162`) — it is *not* read from `PluginBase::DERIVATIVE_SEPARATOR`. The MCP SDK's `NameValidator` rejects `:` in tool/prompt/resource names, and `mcp_server` exposes plugin IDs (including derivative IDs) directly as MCP wire names. The combination means any deriver on any `mcp_server` plugin manager produces invalid MCP names — today only the `mcp_server_tool_bridge` deriver triggers this, but the moment a contributor or downstream site attaches a deriver to any of our plugin managers the same bug fires.

This plan replaces the discovery-layer encoding with `.` for every `mcp_server` plugin manager. Three pieces of infrastructure:

1. **`DotDerivativeDiscoveryDecorator`** — subclass of `ContainerDerivativeDiscoveryDecorator` overriding `encodePluginId()` and `decodePluginId()` to use `.` instead of `:`.
2. **`DotDerivativeSeparatorTrait`** — overrides `DefaultPluginManager::getDiscovery()` to wrap discovery in the new decorator.
3. **`const DERIVATIVE_SEPARATOR = '.'`** on every `mcp_server` plugin base class so introspection (`getBaseId()`, `getDerivativeId()`) agrees with the encoded ID.

After this plan lands, derivative plugin IDs encode as `tool_api.search_nodes`, etc. — directly usable as MCP names with no boundary translation.

The original `echo:echo` warning that motivated this issue is **not fixed by this plan**; it comes from `ToolPluginBase::getRegistrations()`, which plan 38 deletes entirely. Plan 37 fixes derivative encoding; plan 38 deletes the multi-tool composite-name machinery. Together they cover both bug sources.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
| --- | --- | --- |
| All `mcp_server` plugin managers extend `DefaultPluginManager`, which wraps discovery in `ContainerDerivativeDiscoveryDecorator`. The decorator (via its parent `DerivativeDiscoveryDecorator`) hardcodes `:` in `encodePluginId()` and `decodePluginId()`. | Each `mcp_server` plugin manager wraps discovery in `DotDerivativeDiscoveryDecorator` via `DotDerivativeSeparatorTrait`. Plugin IDs encode as `base.derivative`. | The SDK `NameValidator` rejects `:` in MCP names; plugin IDs surface as MCP wire names; derivers must emit valid IDs. |
| `PluginBase::DERIVATIVE_SEPARATOR = ':'` is the introspection separator for `getBaseId()`/`getDerivativeId()`. | Every `mcp_server` plugin base class declares `const DERIVATIVE_SEPARATOR = '.'`. | Without the override, calling `getBaseId()` on a `tool_api.foo` plugin would return the full string and `getDerivativeId()` would return the empty string; introspection must agree with encoding. |
| No tests assert MCP-name validity for derivative IDs. | A kernel test exercises a derivative-emitting plugin under one `mcp_server` plugin manager and asserts (a) `getDefinitions()` keys contain `.` (not `:`) and (b) the keys pass `NameValidator::isValid()`. | Lock the contract so future Drupal core or local changes cannot silently regress it. |
| No documentation describes the convention. | A short reference note (a section in `references/tools/index.md` or a top-level `references/conventions.md`) names the dot separator and points to `DotDerivativeSeparatorTrait`. | The convention must be discoverable to contributors writing new plugin managers or derivers. |

### Background

- `mcp_server` plugin managers (`final class … extends DefaultPluginManager`):
  - `src/Plugin/ToolPluginManager.php`
  - `src/Plugin/ResourceProviderManager.php`
  - `src/Plugin/ResourceTemplateProviderManager.php`
  - `src/Plugin/NotificationProviderManager.php`
  - `src/Plugin/PromptArgumentCompletionProviderManager.php`
  - Traits are compatible with `final` — no class needs to drop the modifier.
- `mcp_server` plugin base classes:
  - `src/Plugin/ToolPluginBase.php`
  - `src/Plugin/ResourceProviderBase.php`
  - `src/Plugin/ResourceTemplateProviderBase.php`
  - `src/Plugin/NotificationProviderBase.php`
  - `src/Plugin/PromptArgumentCompletionProviderBase.php`
- Core classes touched (read-only — we subclass, never patch):
  - `Drupal\Component\Plugin\Discovery\DerivativeDiscoveryDecorator` — encode/decode lives here.
  - `Drupal\Core\Plugin\Discovery\ContainerDerivativeDiscoveryDecorator` — extends the component class and adds container-aware deriver instantiation. `DefaultPluginManager` instantiates this one. Our subclass extends it (not the bare component class) to preserve container injection for derivers like `McpToolConfigDeriver`.
  - `Drupal\Component\Plugin\PluginBase` — declares `DERIVATIVE_SEPARATOR = ':'`. Override on each `mcp_server` plugin base class.
- The `mcp_server_tool_bridge` deriver is the only deriver in the in-tree codebase today. After this plan, its derivative IDs encode as `tool_api.<entity_id>` instead of `tool_api:<entity_id>`. Plan 38 then collapses the bridge entity onto these IDs.
- `composer.json` already pins to Drupal 11.x. The override-surface methods (`encodePluginId`, `decodePluginId`) have stable signatures across Drupal 8/9/10/11.

## Architectural Approach

```mermaid
flowchart LR
  subgraph "Drupal core (untouched)"
    DD[DerivativeDiscoveryDecorator<br/>hardcoded `:`]
    CDD[ContainerDerivativeDiscoveryDecorator] -->|extends| DD
  end
  subgraph "mcp_server"
    DOT[DotDerivativeDiscoveryDecorator<br/>encode/decode use `.`] -->|extends| CDD
    T[DotDerivativeSeparatorTrait<br/>overrides getDiscovery] -->|wires up| DOT
    PM1[ToolPluginManager] -->|uses| T
    PM2[ResourceProviderManager] -->|uses| T
    PM3[ResourceTemplateProviderManager] -->|uses| T
    PM4[NotificationProviderManager] -->|uses| T
    PM5[PromptArgumentCompletionProviderManager] -->|uses| T
    BASE[Each *Base.php<br/>const DERIVATIVE_SEPARATOR = '.']
  end
```

### `DotDerivativeDiscoveryDecorator`

A small subclass of `ContainerDerivativeDiscoveryDecorator` (not the bare `DerivativeDiscoveryDecorator`) at `src/Plugin/Discovery/DotDerivativeDiscoveryDecorator.php`. Two methods overridden:

- `encodePluginId($base_plugin_id, $derivative_id)` — returns `"$base_plugin_id.$derivative_id"` when `$derivative_id` is non-empty, otherwise `$base_plugin_id`.
- `decodePluginId($plugin_id)` — splits on the first `.` (matching core's `explode($sep, $plugin_id, 2)` pattern) and returns the `[base, derivative]` pair, or `[plugin_id, '']` if there is no `.`.

No state, no constructor changes, no other methods.

### `DotDerivativeSeparatorTrait`

A trait at `src/Plugin/DotDerivativeSeparatorTrait.php` that overrides `DefaultPluginManager::getDiscovery()` (or whichever method instantiates the decorator in the parent — verify during implementation). The override mirrors the parent implementation but instantiates `DotDerivativeDiscoveryDecorator` instead of `ContainerDerivativeDiscoveryDecorator`. Each `mcp_server` plugin manager `use`s the trait.

### Plugin Base Class Constants

Every plugin base class under `src/Plugin/*Base.php` declares `const DERIVATIVE_SEPARATOR = '.'`. Without this, `PluginBase::getBaseId()` (which uses `static::DERIVATIVE_SEPARATOR` to split the plugin ID) would not recognise the dot separator and would return the full ID as the base. The kernel test (see Success Criteria) catches this if any base class is missed.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Coupling to Drupal-internal classes**: `DerivativeDiscoveryDecorator` and `ContainerDerivativeDiscoveryDecorator` live under `Drupal\Component\Plugin\Discovery` / `Drupal\Core\Plugin\Discovery`. Their internal API could shift on a Drupal core minor bump.
  - **Mitigation**: Override surface is two short methods whose signatures have been stable across multiple major Drupal versions. CI runs against the pinned Drupal 11.x; a signature change shows up immediately as a method-mismatch error. Doc comment at the top of `DotDerivativeDiscoveryDecorator` names the parent class and the methods overridden.
- **Forgotten constant override on a future plugin base class**: A new `mcp_server` plugin base class added after this plan that does not declare `const DERIVATIVE_SEPARATOR = '.'` would silently break introspection on derivative IDs.
  - **Mitigation**: A targeted unit test reflects on every `*Base.php` class under `src/Plugin/` and asserts the constant is `.`. New base classes that omit the override fail CI.
- **Stored config or cache contains old `:` plugin IDs**: Pre-release dev installs may have cached derivative IDs in plugin definition cache that reference `tool_api:foo`.
  - **Mitigation**: AGENTS.md confirms no BC. A post-deploy `drush cache:rebuild` is sufficient. `mcp_tool_config` entities use entity IDs (not derivative plugin IDs) for storage, so stored config is unaffected.

</details>

<details>
<summary>Implementation Risks</summary>

- **Container-aware deriver instantiation**: `DefaultPluginManager` uses `ContainerDerivativeDiscoveryDecorator` so derivers can implement `ContainerDeriverInterface` and receive services via `create($container, $base_plugin_id)`. Subclassing the wrong base would silently regress container injection for `McpToolConfigDeriver`.
  - **Mitigation**: `DotDerivativeDiscoveryDecorator` extends `ContainerDerivativeDiscoveryDecorator`, not the bare component decorator. The kernel test asserts the bridge deriver receives its constructor arguments correctly (an existing functional test on the bridge already exercises this — confirm it still passes).
- **`getDiscovery()` override point uncertainty**: `DefaultPluginManager` instantiates the decorator inside `getDiscovery()` (lazily) in current Drupal 11. If the override point name or visibility differs, the trait must adapt.
  - **Mitigation**: Read the current `DefaultPluginManager::getDiscovery()` body during implementation and mirror it in the trait. If the lazy-instantiation pattern uses a different method name in the pinned core version, the trait overrides that method instead. The behaviour is covered by the kernel test.

</details>

<details>
<summary>Quality Risks</summary>

- **Documentation drift**: The convention won't be obvious to a contributor reading any single file.
  - **Mitigation**: Add a short note in `references/` describing the dot separator, the trait, and the constant requirement. Cross-link from `references/tools/` content that plan 38 will rewrite.

</details>

## Success Criteria

### Primary Success Criteria

1. `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator` exists and extends `ContainerDerivativeDiscoveryDecorator`. `encodePluginId()` returns `base.derivative`; `decodePluginId()` splits on `.`.
2. `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` exists. Every `mcp_server` plugin manager (`ToolPluginManager`, `ResourceProviderManager`, `ResourceTemplateProviderManager`, `NotificationProviderManager`, `PromptArgumentCompletionProviderManager`) `use`s it.
3. Every `mcp_server` plugin base class declares `const DERIVATIVE_SEPARATOR = '.'`.
4. With `mcp_server_examples` enabled and at least one bridge `mcp_tool_config` entity present, `\Drupal::service('plugin.manager.mcp_server.tool')->getDefinitions()` contains a key like `tool_api.<entity_id>` and **no** key produced by the bridge deriver contains `:`.
5. `getBaseId()` on a derivative plugin instance returns the base ID (`tool_api`); `getDerivativeId()` returns the derivative portion (`<entity_id>`).
6. Pre-existing `echo:echo`/`content_lookup:content_lookup` warnings remain in logs (they originate from `ToolPluginBase::getRegistrations()`, deleted by plan 38). This is expected and explicitly out of scope here.
7. Full test suite (`vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`), `phpcs`, and `phpstan` are green.

## Self Validation

1. `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
2. `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
3. `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
4. `cd /var/www/html/web/modules/contrib/mcp_server && grep -rn "DotDerivativeDiscoveryDecorator\|DotDerivativeSeparatorTrait" src/ | grep -v vendor` — both symbols present.
5. For each `*Manager.php` under `src/Plugin/`, confirm the file references `DotDerivativeSeparatorTrait`. For each `*Base.php` under `src/Plugin/`, confirm it declares `const DERIVATIVE_SEPARATOR = '.'`.
6. Boot Drupal with `mcp_server_examples` enabled and create one `mcp_tool_config` entity. Run `drush php:eval 'print_r(array_keys(\Drupal::service("plugin.manager.mcp_server.tool")->getDefinitions()));'` and confirm the bridge derivative key is `tool_api.<entity_id>` (not `tool_api:<entity_id>`).
7. `drush watchdog:show --severity=Warning` shows no MCP-name-invalid warnings for the bridge derivative. The `echo:echo`/`content_lookup:content_lookup` warnings remain — those are plan 38's territory.

## Documentation

- Add a short reference note (placement during implementation: a new section in `references/tools/index.md` or a new `references/conventions.md` — implementer's call) covering the dot separator, the decorator, the trait, and the constant requirement on plugin base classes.
- AGENTS.md unchanged; the file documents build/test rules, not separator conventions.
- No README changes required.

## Resource Requirements

### Development Skills

- Drupal plugin system internals: `DefaultPluginManager`, `ContainerDerivativeDiscoveryDecorator`, `PluginBase`.
- PHP traits and `final` class semantics.
- PHPUnit kernel testing patterns for plugin discovery.

### Technical Infrastructure

- Drupal 11.x, PHP 8.3+, `mcp/sdk ^0.4.0` (already required).
- PHPCS / PHPStan in `vendor/`.

## Integration Strategy

- This plan lands first on its own branch (branch name to be created — likely `3585864--derivative-separator` or analogous).
- Plan 38 (`3585863--drop-multi-tool-support`) is a strict downstream consumer: it cannot start until this plan merges. Plan 38 then collapses the bridge entity onto `tool_api.<entity_id>` IDs, deletes the multi-tool composite-name machinery (`getRegistrations()`, `parseToolId()`, `getAllTools()`, `getTool()`), and stops emitting the `echo:echo` warnings.
- The `echo:echo`/`content_lookup:content_lookup` warnings remain in logs between plan 37 merging and plan 38 merging. That gap is intentional — plan 38 owns the deletion. Patching the composite path here would be discarded code.

## Notes

- The narrow scope ("derivative encoding only") is deliberate. The original work order's `echo:echo` warning comes from a different code path (`ToolPluginBase::getRegistrations()` composite name) that plan 38 deletes outright. Mixing the two fixes into one plan would mean writing a separator-fix in `getRegistrations()` only to delete the method in the next plan.
- Overriding `PluginBase::DERIVATIVE_SEPARATOR` alone is not sufficient — that constant is consulted only by `getBaseId()`/`getDerivativeId()` (introspection), while the actual encode/decode of plugin IDs lives in `DerivativeDiscoveryDecorator` which hardcodes `:`. The constant override on plugin base classes is paired with the discovery-decorator subclass; together they keep encoding and introspection consistent.
- The trait could in principle be extracted into a separate utility module for other Drupal modules with similar constraints. Out of scope for this plan; the trait stays in `mcp_server`.
- If a future Drupal core release adds a plugin-manager-level setting for the derivative separator, this infrastructure can be replaced with the core mechanism. Until then, the override is necessary.

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### Dependency Diagram

```mermaid
graph TD
    001[Task 001: Create DotDerivativeDiscoveryDecorator] --> 002[Task 002: Create DotDerivativeSeparatorTrait]
    002 --> 003[Task 003: Apply trait + DERIVATIVE_SEPARATOR constant to all mcp_server plugins]
    003 --> 004[Task 004: Add unit + kernel tests for dot-separator contract]
    003 --> 005[Task 005: Document the dot-separator convention in references/]
```

### ✅ Phase 1: Discovery decorator
**Parallel Tasks:**
- ✔️ Task 001: Create `DotDerivativeDiscoveryDecorator`

### ✅ Phase 2: Discovery trait
**Parallel Tasks:**
- ✔️ Task 002: Create `DotDerivativeSeparatorTrait` (depends on: 001)

### ✅ Phase 3: Apply across plugin managers and base classes
**Parallel Tasks:**
- ✔️ Task 003: Apply trait + `DERIVATIVE_SEPARATOR` constant to all mcp_server plugins (depends on: 002)

### ✅ Phase 4: Tests and documentation
**Parallel Tasks:**
- ✔️ Task 004: Add unit + kernel tests for dot-separator contract (depends on: 003)
- ✔️ Task 005: Document the dot-separator convention in references/ (depends on: 003)

### Post-phase Actions

After each phase, run the POST_PHASE validation hook (`phpcs`, `phpstan`, full test suite per AGENTS.md).

### Execution Summary
- Total Phases: 4
- Total Tasks: 5

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-26

### Results

Replaced Drupal's hardcoded `:` derivative separator with `.` across every `mcp_server` plugin manager. Three pieces of infrastructure now in place:

- `Drupal\mcp_server\Plugin\Discovery\DotDerivativeDiscoveryDecorator` — subclass of `ContainerDerivativeDiscoveryDecorator` overriding `encodePluginId()` and `decodePluginId()` to use `.`. Container-aware deriver instantiation preserved.
- `Drupal\mcp_server\Plugin\DotDerivativeSeparatorTrait` — overrides `DefaultPluginManager::getDiscovery()` to wrap discovery in the dot decorator. Mixed into all 5 plugin managers (`ToolPluginManager`, `ResourceProviderManager`, `ResourceTemplateProviderManager`, `NotificationProviderManager`, `PromptArgumentCompletionProviderManager`).
- `public const DERIVATIVE_SEPARATOR = '.'` declared on all 5 plugin base classes.

Bridge derivative IDs now encode as `tool_api.<entity_id>` and pass `Mcp\Capability\Tool\NameValidator::isValid()`. Updated `McpToolConfigDeriverTest` to assert the new key shape; added `PluginBaseDerivativeSeparatorTest` (unit, reflection over all `*Base.php`) and `DerivativeSeparatorTest` (kernel, NameValidator round-trip). Documented the convention in a new `references/conventions.md` and refreshed stale `tool_api:<entity_id>` references in `references/tools/`.

Final test counts: 14 tests, 111 assertions, 0 failures. `phpcs` and `phpstan` clean.

### Noteworthy Events

- **Pre-existing eager discovery assignments**: Phase 3 implementation surfaced that 4 of 5 managers (`ResourceProviderManager`, `ResourceTemplateProviderManager`, `NotificationProviderManager`, `PromptArgumentCompletionProviderManager`) eagerly assigned `$this->discovery = new AttributeClassDiscovery(...)` in their constructors with NO derivative decorator at all — bypassing both `ContainerDerivativeDiscoveryDecorator` (the existing default) and the new `DotDerivativeDiscoveryDecorator`. This was pre-existing tech debt, not introduced by plan 37, but it would have silently neutered the trait. Removed the eager assignments and the now-unused `AttributeClassDiscovery` imports; the parent constructor's 5th arg (`pluginDefinitionAttributeName`) plus the trait's lazy `getDiscovery()` reproduces the same discovery shape, now correctly wrapped.
- **Plan-aligned scope discipline**: The original work-order `echo:echo` warning is NOT fixed by this plan — it originates from `ToolPluginBase::getRegistrations()`, which plan 38 deletes outright. Plan 37 strictly addresses derivative encoding. Per the plan's clarifications, the warning persists between plan 37 merging and plan 38 merging, then disappears.
- **Hallucinating sub-agent**: The technical-writer sub-agent reported success on Task 5 but had not actually written any files (its tool palette didn't include filesystem write tools). The coordinator caught this on verification and authored the documentation (`references/conventions.md`, cross-link, stale-reference fixes) directly.

### Necessary follow-ups

- **Plan 38**: Strict downstream consumer. Will collapse the bridge entity onto `tool_api.<entity_id>` IDs, delete the multi-tool composite-name machinery (`ToolPluginBase::getRegistrations()`, `ToolPluginManager::getAllTools()`, `parseToolId()`, `getTool()`), and stop emitting the `echo:echo` warnings. Cannot start until plan 37 merges.
- **Documentation in `references/tools/tool-registration.md` line 12** still mentions `tool_api:my_tool` as an `mcpName` example. That reference is to the composite name from `ToolPluginBase::getRegistrations()` (not the derivative encoding), which plan 38 deletes. Left untouched here on purpose.
