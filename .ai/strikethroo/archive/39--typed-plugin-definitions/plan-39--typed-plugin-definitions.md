---
id: 39
summary: "Replace the ToolRegistration DTO and array-based plugin definitions across mcp_server with typed PluginDefinitionInterface objects produced directly by attribute discovery and derivers."
created: 2026-04-29
---

# Plan: Typed Plugin Definitions Across All Plugin Types

## Original Work Order
> I am on a simplification journey and I want you to investigate if the
> registration DTO is really necessary. It feels like a pattern that we could
> avoid by leveraging the plugin definition. If this is possible, we should
> make the plugin definition be a typed object that we can use instead. I
> don't really like hurling arrays around like a savage.

## Plan Clarifications

| Question | Answer |
| --- | --- |
| Which simplification approach? | Typed plugin-definition object — applied across the board, not only tools. |
| What about the unused `configEntity` field on `ToolRegistration`? | Drop it entirely. No production code reads it; only one test asserts on it. |
| Drop the unused `ToolPluginManager::getTool()` lookup? | Yes, remove it. |
| Backwards compatibility? | None. Module is unreleased per `AGENTS.md`. |

## Executive Summary

Today the `mcp_server` module passes plugin metadata around in two different
shapes: the array plugin definition produced by Drupal's discovery layer and a
parallel `ToolRegistration` DTO that `ToolPluginBase::getRegistration()`
constructs by re-reading the array. The DTO duplicates the definition, hides
which fields the SDK actually consumes, and exists only for tools — the other
four plugin types (`ResourceProvider`, `ResourceTemplateProvider`,
`Notification`, `PromptArgumentCompletionProvider`) read the same array shape
inline through `$this->pluginDefinition['key']` lookups.

This plan replaces both the DTO and the array shape with typed
`PluginDefinitionInterface` objects, one per plugin type. The `#[Tool]`,
`#[ResourceProvider]`, `#[ResourceTemplateProvider]`, `#[Notification]` and
`#[PromptArgumentCompletionProvider]` attributes will produce typed definition
objects via `AttributeBase::get()`. Derivers (`McpToolConfigDeriver`) will emit
the same typed object instead of an associative array. Plugin bases, the
plugin managers and `McpServerFactory` will read typed properties instead of
array keys, and the `ToolRegistration` DTO together with
`ToolPluginInterface::getRegistration()`, `ToolPluginManager::getRegistrations()`
and `ToolPluginManager::getTool()` will be deleted in favour of a single
`getDefinitions(): iterable<TypedDefinition>` flow.

The benefit is one canonical, typed shape per plugin type — no more keyed
arrays threaded through bases, managers, the factory and tests; no more
parallel registration DTO; static analysis (PHPStan) gains real property types
and IDE refactors become trustworthy. Because the module is unreleased there
is no BC layer; the cleanup is a straight refactor with no shims.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
| --- | --- | --- |
| `Tool` attribute is purely metadata; `ToolPluginBase::getRegistration()` re-reads `pluginDefinition['inputSchema']`, `['readOnly']`, `['destructive']`, `['idempotent']`, `['openWorld']`, `['label']`, `['description']`, `['outputSchema']` and builds a separate `ToolRegistration` DTO. | `Tool` attribute's `get()` returns a typed `ToolDefinition` object that holds those exact properties; no DTO; no re-read. | Two parallel shapes for the same data is exactly the "hurling arrays" pattern the user wants gone. |
| `McpServerFactory::registerTools()` iterates `[ToolRegistration, plugin]` tuples from `ToolPluginManager::getRegistrations()` and reads `$registration->mcpName`, `->title`, `->description`, `->inputSchema`, `->outputSchema`, `->annotations[*]`. | `McpServerFactory` iterates plugins from `ToolPluginManager::getDefinitions()`, reads typed `ToolDefinition` properties, and constructs the SDK `Builder::addTool()` call directly. | Removes a manager method, the tuple iterator, and the DTO; collapses three ways of asking "what is this tool?" into one. |
| `ToolApi::getRegistration()` overrides the base to load an `McpToolConfig` entity from `mcp_tool_config_id` and stuff it into a new `ToolRegistration`. The `configEntity` field has zero production consumers; only `ToolApiRegistrationTest::assertRegistrationIsHydrated()` asserts on it. | `ToolApi::getRegistration()` deleted. The `mcp_tool_config_id` derivative key remains on the typed `ToolDefinition` (used at execute-time if needed); the test asserts the typed definition's `mcpToolConfigId` instead of loading an entity. | Removes a dead field, an override, an entity load on every registration, and a misleading test. |
| `ToolPluginManager::getRegistrations()` yields tuples and `getTool(string $mcpName): ?ToolRegistration` performs a linear scan. `getTool()` has zero callers. | `ToolPluginManager::getDefinitions()` returns the typed objects keyed by plugin id (DefaultPluginManager already does this). `getTool()` deleted. | Honours YAGNI; one canonical accessor per manager. |
| `ResourceProviderBase`, `ResourceTemplateProviderBase` read `$this->pluginDefinition['id']`, `['label']`, `['description']`, `['module_dependencies']` directly. Same for `NotificationProviderBase` and `PromptArgumentCompletionProviderBase` (which use the array shape transparently). | Each base reads typed properties from `$this->pluginDefinition->id`, `->label`, etc. | Same simplification applied uniformly so the codebase has one mental model for plugin definitions. |
| `McpToolConfigDeriver::getDerivativeDefinitions()` returns associative arrays merged with `+ $base_plugin_definition`. | Deriver returns instances of `ToolDefinition` cloned from the base attribute definition, with derivative-specific fields populated through `withDerivative(...)` (an immutable copy method) or constructor. | Keeps deriver output type-consistent with discovery output. |
| `ToolApiRegistrationTest` asserts `$found->configEntity` is a loaded `McpToolConfig`. | Test asserts `$definition->mcpToolConfigId === 'my_tool'` and `$definition->toolId === 'mcp_server_test:example'`. | Reflects the actual contract; no longer loads an entity that nobody consumes. |

### Background

`AttributeBase::get()` in Drupal Core returns the attribute object itself when
the attribute implements `PluginDefinitionInterface` (or any subclass thereof).
`DefaultPluginManager` then carries the typed definition through
`getDefinitions()` and `createInstance()` exactly like an array — Drupal's
plugin layer is array-or-object-agnostic. The `Drupal\Core\Action\Plugin\Action`
manager and a few migration plugins already use this pattern; we are not
inventing anything.

The `ToolRegistration` DTO was originally added to insulate the SDK call-site
from the array layout. With the planned move to typed definitions that
abstraction loses its purpose, since the typed definition itself becomes the
contract.

The `configEntity` field is investigative dead code: it is set in
`ToolApi::getRegistration()`, validated only by `ToolApiRegistrationTest`, and
read by no production caller. Carrying a loaded `ConfigEntityInterface` on a
runtime registration object also entangles the registration with entity
storage cacheability, which is undesirable; the `mcp_tool_config_id` string
on the definition is enough — `ToolApi::execute()` already loads what it
needs at runtime via `tool_id`.

`ResourceProviderManager`, `ResourceTemplateProviderManager`,
`NotificationProviderManager` and `PromptArgumentCompletionProviderManager`
do not currently use a registration DTO; they read array keys directly. The
same typed-definition treatment must be applied to them so the module has
one consistent pattern, not five different ones.

## Architectural Approach

The refactor introduces one typed `*Definition` class per attribute, has each
attribute extend its definition class so `AttributeBase::get()` returns the
typed object verbatim, and migrates every consumer (plugin bases, plugin
managers, factory, deriver, tests) to read typed properties.

```mermaid
graph LR
  A[#Tool / #ResourceProvider / etc.] -->|extends| D[ToolDefinition / ResourceProviderDefinition / ...]
  D -->|implements| P[PluginDefinitionInterface]
  Disc[AttributeClassDiscovery] -->|attribute->get returns| D
  Der[McpToolConfigDeriver] -->|emits clones of| D
  Mgr[Plugin managers] -->|getDefinitions returns iterable of| D
  Base[Plugin bases] -->|reads typed props from| D
  Fac[McpServerFactory.registerTools] -->|reads typed props, calls Builder| SDK[mcp/sdk Server\\Builder]
  Mgr --> Fac
  Base --> Fac

  classDef del fill:#ffd6d6,stroke:#c00;
  Reg[ToolRegistration DTO]:::del
  GR[ToolPluginInterface::getRegistration]:::del
  GRS[ToolPluginManager::getRegistrations / getTool]:::del
```

### Typed Definition Classes

**Objective**: Provide one `final readonly` PHP class per attribute that
captures every field the runtime cares about and implements
`PluginDefinitionInterface`.

Five new classes live next to the attributes in `src/Definition/`:

- `ToolDefinition` — id, class, provider, label, description,
  module_dependencies, deriver, inputSchema, outputSchema, readOnly,
  destructive, idempotent, openWorld, plus optional derivative-only fields
  `toolId` and `mcpToolConfigId` (used by `mcp_server_tool_bridge`'s ToolApi
  derivatives).
- `ResourceProviderDefinition` — id, class, provider, label, description,
  module_dependencies.
- `ResourceTemplateProviderDefinition` — same shape as ResourceProvider.
- `NotificationDefinition` — id, class, provider, label, description.
- `PromptArgumentCompletionProviderDefinition` — id, class, provider, label,
  description.

Each implements `Drupal\Component\Plugin\Definition\PluginDefinitionInterface`
(supplying `id`, `class`, `provider`) and exposes the rest as `public readonly`
properties. They all expose a `withClass(string $class): static` and (where
applicable) a `withDerivative(string $derivativeId, ...): static` helper to
support the immutable copies that discovery and derivers need to make.

The attribute classes (`Tool`, `ResourceProvider`, `ResourceTemplateProvider`,
`Notification`, `PromptArgumentCompletionProvider`) extend their definition
class. Their constructors call the parent constructor with the captured
metadata. `AttributeBase::get()` continues to return `$this`, which is now a
typed definition object.

### Plugin Manager Adjustments

**Objective**: Have each plugin manager hand out typed definitions and
construct typed plugin instances.

`DefaultPluginManager::getDefinitions()` already returns whatever the
discovery layer produced. The only manager-side change is to override
`processDefinition()` (or rely on the default) to keep the typed object
intact instead of normalising to an array, and to update `createInstance()`
on the four managers that override it to set `$plugin_definition` to the
typed object. PHPDoc on the managers is tightened to declare the typed
return type.

`ToolPluginManager` loses two methods entirely:

- `getRegistrations(): iterable<[ToolRegistration, ToolPluginInterface]>` —
  the only caller (`McpServerFactory::registerTools()`) is migrated to
  `getDefinitions()`.
- `getTool(string $mcpName): ?ToolRegistration` — zero callers.

The MCP NameValidator pattern check and the duplicate-name warning that
currently live in `getRegistrations()` move into a small private validator
inside `McpServerFactory::registerTools()`, which is the only place that
actually cares about wire validity at registration time.

### Plugin Base Updates

**Objective**: Replace `$this->pluginDefinition['key']` reads with typed
property access.

`ToolPluginBase`, `ResourceProviderBase`, `ResourceTemplateProviderBase`,
`NotificationProviderBase` and `PromptArgumentCompletionProviderBase` move to
`$this->pluginDefinition->label`, `->description`, `->module_dependencies`,
etc. The `getRegistration()` method, the `ToolRegistration` import and the
DTO instantiation in `ToolPluginBase` are deleted. `ToolPluginInterface`
loses the `getRegistration()` declaration.

### Deriver Update

**Objective**: Make `McpToolConfigDeriver` emit `ToolDefinition` instances
rather than associative arrays.

`McpToolConfigDeriver::getDerivativeDefinitions()` accepts the typed base
definition and returns an array of `ToolDefinition` clones produced via
`$base->withDerivative(derivativeId: $id, mcpToolConfigId: $id, toolId:
$tool_id, description: $description, inputSchema: $schema, destructive:
$tool_definition->isDestructive())`. The structural keys
(`mcp_tool_config_id`, `tool_id`, schema overrides) become typed properties
on `ToolDefinition`. The deriver no longer manually merges
`$base_plugin_definition`; the immutable-copy helper handles that.

`ToolApi::execute()` switches its `$this->pluginDefinition['tool_id']` lookup
to `$this->pluginDefinition->toolId`. `ToolApi::getRegistration()` is
deleted entirely.

### Factory Migration

**Objective**: Have `McpServerFactory::registerTools()` consume typed
definitions and validate names locally.

The factory iterates `$this->toolPluginManager->getDefinitions()`, creates
the plugin instance via `createInstance($id)` (preserving the
"plugin acts as RuntimeToolHandlerInterface" contract), then calls
`Builder::addTool(handler: $plugin, name: $definition->id,
title: $definition->label, description: $definition->description,
inputSchema: $definition->inputSchema, outputSchema: $definition->outputSchema,
annotations: new ToolAnnotations(...))` reading flags from the typed
definition. Name validation and duplicate-name warning logic move here.

The other `register*()` methods on the factory get small typed-definition
clean-ups where they currently call `$plugin->getDescription()` / etc.,
but the resource/prompt registration flow does not change shape.

### Test Updates

**Objective**: Update the only registration test to assert against the
typed definition shape.

`ToolApiRegistrationTest::assertRegistrationIsHydrated()` is renamed to
something like `assertDerivativeDefinitionIsTyped()` and asserts:

- `$definitions['tool_api.my_tool']` is an instance of `ToolDefinition`.
- `$definition->mcpToolConfigId === 'my_tool'`.
- `$definition->toolId === 'mcp_server_test:example'`.
- `$definition->inputSchema['properties']['message']` exists.

The `configEntity` assertion is removed. No new test is needed for the
deleted methods.

### Coordination With In-Flight Branches

The current branch `3585862--drop-custom-tool-call` has already collapsed
the SDK-dispatch shim, so plugins are now the SDK's
`RuntimeToolHandlerInterface`. This plan layers cleanly on top of that and
on `38--drop-multi-tool-support` (single tool per plugin); both assumptions
are required for the typed definition to map 1:1 to a single SDK
registration call.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Drupal cache layer serialises plugin definitions**: `DefaultPluginManager`
  caches definitions in a `CacheBackendInterface`. Typed objects must be
  cleanly serialisable.
    - **Mitigation**: All typed definitions are `final readonly` classes with
      scalar / array properties and `TranslatableMarkup` (already used in
      attributes today) — Drupal serialises these every day. A kernel test
      asserts cached and uncached `getDefinitions()` return equivalent typed
      objects.
- **`AttributeBase::get()` contract drift**: relies on Drupal's behaviour of
  returning the attribute object as-is when it implements
  `PluginDefinitionInterface`.
    - **Mitigation**: Verify with a smoke test (kernel-level) that
      `$manager->getDefinition('echo')` returns a `ToolDefinition`. If a
      future Drupal release changes that contract we can override
      `AttributeClassDiscovery::prepareAttributeDefinition()` in our managers,
      but that bridge stays unbuilt unless we hit it.
- **`processDefinition()` may coerce typed objects to arrays**: some
  `DefaultPluginManager` overrides assume array shape.
    - **Mitigation**: Override `processDefinition()` on each manager with a
      no-op (or a typed validator) and document the constraint.
</details>

<details>
<summary>Implementation Risks</summary>

- **Wider blast radius than tools-only**: applying the change to four extra
  plugin types touches more files.
    - **Mitigation**: The change per non-tool base is mechanical (swap
      `$this->pluginDefinition['key']` for `->key`). PHPStan will flag
      anything missed because typed properties produce real type errors on
      undefined keys.
- **Deriver-emitted definitions diverge from attribute-emitted ones**:
  derivatives need extra fields (`mcpToolConfigId`, `toolId`).
    - **Mitigation**: Define those as nullable typed properties on
      `ToolDefinition` itself with `NULL` default. The base `Tool` attribute
      passes `NULL`; the deriver's `withDerivative()` populates them.
- **Static plugin tests rely on array access**: kernel tests in
  `tests/src/Kernel` may read `$def['inputSchema']`.
    - **Mitigation**: `phpstan analyse` and the existing test suite will
      flag any remaining array-style access. Sweep before committing.
</details>

<details>
<summary>Quality Risks</summary>

- **`ToolApiRegistrationTest` loses semantic coverage of entity loading**:
  removing the `configEntity` assertion drops one signal.
    - **Mitigation**: That assertion did not cover any production behaviour
      (no caller reads the entity from the registration). The replacement
      assertion on `mcpToolConfigId` covers the only contract that matters:
      derivative metadata reaches the runtime definition.
</details>

## Success Criteria

### Primary Success Criteria

1. `ToolRegistration` class is deleted; the symbol does not appear anywhere
   under `mcp_server/` (verified by `grep -r 'ToolRegistration' web/modules/contrib/mcp_server/`).
2. `ToolPluginInterface::getRegistration()`,
   `ToolPluginManager::getRegistrations()` and
   `ToolPluginManager::getTool()` are deleted; no callers remain.
3. Each of the five attribute classes extends a typed `*Definition`
   class implementing `PluginDefinitionInterface`. `getDefinitions()` on
   every plugin manager returns instances of those typed classes (verified
   by a kernel smoke test per manager).
4. No plugin base in `src/Plugin/*Base.php` reads from
   `$this->pluginDefinition[...]` array keys; all reads are typed property
   access.
5. `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` passes at
   the current configured level with no new errors.
6. Full PHPUnit suite (`tests/`, `modules/mcp_server_tool_bridge/tests/`,
   `modules/mcp_server_oauth/tests/`) passes.

## Self Validation

After implementation, an LLM verifies:

1. Run `grep -rn "ToolRegistration\|->getRegistration\|getRegistrations\|getTool(" web/modules/contrib/mcp_server/src web/modules/contrib/mcp_server/modules --include="*.php"` and confirm there are no production-code matches (only documentation/comments are acceptable, ideally none).
2. Run `grep -rn "pluginDefinition\['" web/modules/contrib/mcp_server/src web/modules/contrib/mcp_server/modules --include="*.php"` and confirm zero hits in non-test code.
3. From `/var/www/html`, run `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` and confirm no new errors compared with the baseline on `main`.
4. From `/var/www/html`, run `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/` and confirm all tests pass.
5. From `/var/www/html`, run `vendor/bin/drush mcp:server` (or hit `GET /_mcp` via `curl` with an `initialize` request) and confirm the server still advertises tools/resources/prompts. Capture the JSON response that lists tools and resources, and confirm no schema regression versus the baseline captured before the refactor.
6. Open the admin tool config UI page provided by `mcp_server_ui` (e.g. `/admin/config/mcp_server/tools`) using `curl` or Playwright, and confirm the page lists tools using the typed definition (no PHP warnings from missing array keys in the Drupal log).
7. Run `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` and confirm no style regressions.

## Documentation

- Update `references/tools/index.md` to describe the typed `ToolDefinition`
  contract instead of the registration DTO.
- Update `AGENTS.md` (the "Tool system" guidance bullet) to point at
  `ToolDefinition` and clarify that derivers must emit `ToolDefinition`
  instances. Remove any mentions of `ToolRegistration` and `getRegistration()`.
- Add a short section to `references/sdk/index.md` describing how the typed
  definition flows from attribute discovery to `Builder::addTool()`.
- Where `references/resources/`, `references/prompts/` or
  `references/notifications/` describe array-keyed plugin definitions, replace
  with the new typed-definition examples.

## Resource Requirements

### Development Skills

- Drupal plugin system internals: `DefaultPluginManager`,
  `AttributeClassDiscovery`, `PluginDefinitionInterface`, plugin derivers.
- PHP 8.3 features: `final readonly` classes, named arguments, immutable
  copy via `clone with` patterns.
- `mcp/sdk ^0.4.0` `Server\Builder` API (already known to this codebase).

### Technical Infrastructure

- PHPUnit (kernel tests for plugin definition smoke tests).
- PHPStan (existing configuration in `phpstan.neon`).
- PHPCS with `Drupal` and `DrupalPractice` standards.
- Drush + the existing test fixtures in `mcp_server_test`.

## Notes

- The `mcp_server_oauth` submodule attaches per-tool OAuth metadata via
  third-party settings on `McpToolConfig`; that flow is independent of the
  `ToolRegistration` DTO and does not need changes.
- The unused `mcp_server_ui` admin forms read the plugin manager via
  `getAvailableDefinitions()`. They will pick up typed definitions for free
  but their templates may need a one-line change if they currently rely on
  array access for label/description rendering — to be verified during
  implementation.
- This refactor is intentionally scoped to plugin definitions. The prompt
  config entity (`McpPromptConfig`) and resource config (stored in
  `mcp_server.resource_*_providers` config) are not plugin definitions and
  are out of scope.

## Execution Blueprint

**Validation Gates:**
- Reference: `.ai/task-manager/config/hooks/POST_PHASE.md`

### ✅ Phase 1: Foundation

**Parallel Tasks:**
- ✔️ Task 001: Create the five typed `*Definition` classes under
  `src/Definition/` implementing `PluginDefinitionInterface` and overriding
  `AttributeBase::get()` to return `$this`.

### ✅ Phase 2: Migrate Consumers to Typed Definitions

**Parallel Tasks:**
- ✔️ Task 002: Migrate the Tool plugin chain end-to-end — attribute, base,
  interface, manager (drop `getRegistrations`/`getTool`), factory,
  `ToolApi`, `McpToolConfigDeriver`, delete `ToolRegistration`, update the
  tool-bridge kernel tests (depends on: 001).
- ✔️ Task 003: Migrate the `ResourceProvider` and `ResourceTemplateProvider`
  chains — attributes, bases, managers, the shared
  `ResourcePluginSettingsFormBase`, and the two affected kernel tests
  (depends on: 001).
- ✔️ Task 004: Migrate the `Notification` and
  `PromptArgumentCompletionProvider` chains — attributes, managers, and
  `PluginSelectionFormTrait` (depends on: 001).

### ✅ Phase 3: Documentation

**Parallel Tasks:**
- ✔️ Task 005: Update `references/tools/`, `references/sdk/`, AGENTS.md, and
  the resource/prompt/notification reference pages to describe typed
  definitions instead of `ToolRegistration` and array-keyed reads
  (depends on: 002, 003, 004).

### Post-phase Actions

After Phase 2: run the full test suite
(`vendor/bin/phpunit web/modules/contrib/mcp_server/tests/
  web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/
  web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`),
PHPStan (`vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`),
and PHPCS (`vendor/bin/phpcs --standard=Drupal,DrupalPractice
  web/modules/contrib/mcp_server/`). Confirm `grep -rn 'ToolRegistration'
web/modules/contrib/mcp_server/` returns no production-code matches.

After Phase 3: re-grep for `ToolRegistration` / `getRegistration` /
`getRegistrations` / `getTool(` across `references/`, `AGENTS.md`,
`CLAUDE.md`, `README.md` to confirm the docs are clean.

### Execution Summary
- Total Phases: 3
- Total Tasks: 5

```mermaid
graph TD
    001[Task 001: Typed Definition classes]
    002[Task 002: Tool chain migration]
    003[Task 003: Resource and ResourceTemplate migrations]
    004[Task 004: Notification + Completion migrations]
    005[Task 005: Documentation refresh]

    001 --> 002
    001 --> 003
    001 --> 004
    002 --> 005
    003 --> 005
    004 --> 005
```

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-29

### Results

- Five `final readonly`-shaped abstract definition classes added under
  `src/Definition/`. Each implements `PluginDefinitionInterface`; the Tool
  variant additionally implements `DerivablePluginDefinitionInterface`.
- All five attribute classes (`Tool`, `ResourceProvider`,
  `ResourceTemplateProvider`, `Notification`,
  `PromptArgumentCompletionProvider`) now extend their typed Definition
  parent. `AttributeBase::get(): static` returns the typed object verbatim.
- `ToolPluginInterface::getRegistration()`,
  `ToolPluginManager::getRegistrations()`, `ToolPluginManager::getTool()`,
  and the `ToolRegistration` DTO are deleted. The MCP NameValidator regex
  and duplicate-name handling now live inline in
  `McpServerFactory::registerTools()`.
- `ToolApi::getRegistration()` and the unused `EntityTypeManagerInterface`
  injection are removed. `ToolApi::execute()` reads `toolId` via the typed
  property.
- `McpToolConfigDeriver::getDerivativeDefinitions()` returns
  `ToolDefinition` clones via `withDerivative()` instead of associative
  arrays. Two kernel tests (`ToolApiRegistrationTest`,
  `McpToolConfigDeriverTest`) and two resource discovery tests assert on
  typed property access.
- All five plugin bases read `$this->pluginDefinition->property` in place
  of `$this->pluginDefinition['key']`. Plugin managers read
  `$plugin_definition->getClass()` in `createInstance()`.
- `mcp_server_ui` form code (`ResourcePluginSettingsFormBase`,
  `PluginSelectionFormTrait`) reads typed properties on the definitions it
  iterates.
- Documentation under `references/tools/`, `references/sdk/`, and
  `AGENTS.md` is rewritten to describe the typed contract.
- PHPStan, PHPCS, and the full PHPUnit suite (20 tests, 293 assertions)
  pass.

### Noteworthy Events

- **LSP fatal between AttributeBase and PluginDefinitionInterface.**
  `AttributeBase::setClass(string $class): void` is incompatible with
  `PluginDefinitionInterface::setClass($class)` (the interface is untyped /
  mixed). PHP fatals at class load when a class extends AttributeBase and
  implements PluginDefinitionInterface unless a child class widens the
  parameter type. Each Definition class therefore overrides `setClass` with
  an untyped (`mixed`) parameter that delegates to `parent::setClass()`. A
  `// phpcs:ignore Generic.CodeAnalysis.UselessOverridingMethod.Found`
  directive sits above the override (with a docblock explaining why) so
  PHPCS does not flag the necessary indirection.
- **DerivativeDiscoveryDecorator array-cast warning.** Drupal's
  `DerivativeDiscoveryDecorator::getDeriverClass()` casts non-array plugin
  definitions to array unconditionally and then reads `$cast['id']`. Since
  AttributeBase keeps `$id` protected, the cast key is mangled and the
  read produced an `Undefined array key "id"` warning. Resolved by making
  `ToolDefinition` implement `DerivablePluginDefinitionInterface` (so the
  decorator's first branch matches) AND making `$deriver` a `private`
  promoted property so the array-cast fallback's `isset(...['deriver'])`
  guard fails fast instead of falling through.
- **Plan asymmetry on `withDerivative()`.** The original task notes had
  `Tool::__construct` only accept the user-facing 11 parameters, but
  `ToolDefinition::withDerivative()` calls `new static(...)` with the full
  13-parameter signature (including `toolId`/`mcpToolConfigId`). `Tool`
  was extended to accept those two derivative-only parameters with NULL
  defaults so the clone works; users continue to ignore them in real
  attribute usage.
- **Logger removal from ToolPluginManager.** Dropping `getRegistrations()`
  / `getTool()` left the `LoggerInterface` constructor argument unused.
  Removed both from the manager and from `mcp_server.services.yml`. The
  warning logging moved into `McpServerFactory::registerTools()`, which
  already has its own logger.

### Necessary follow-ups

None. The PHPStan baseline, PHPCS, and the full test suite are green.
