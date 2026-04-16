---
id: 32
summary: "Extract the three example plugins (ContentEntityResourceTemplate, EntityQueryCompletionProvider, StaticListCompletionProvider) from mcp_server core into a new bundled `mcp_server_examples` submodule, completing the modularization milestone and removing core's last JSON:API coupling."
created: 2026-04-15
---

# Plan: Extract `mcp_server_examples` Submodule (Modularization Milestone Phase 5)

## Original Work Order

> for the implementation of milestone @.ai/task-manager/scratch/milestone-modularization/05* while keeping the big picture in mind @.ai/task-manager/scratch/milestone-modularization/00*
>
> Use plan ID 32, do not bother calculating it.

## Executive Summary

This plan implements phase 5 — the final phase — of the `mcp_server`
modularization milestone (see `scratch/milestone-modularization/00-overview.md`).
It relocates the three example plugins shipping inside core today into a new
bundled opt-in submodule, `mcp_server_examples`. After this extraction, core's
`src/Plugin/` tree contains only plugin-type scaffolding: attributes,
interfaces, base classes, and managers. Sites that want ready-made
Drupal-aware example plugins enable the submodule; sites that bring their own
providers get a clean slate.

Moving `ContentEntityResourceTemplate` removes core's last reference to the
`drupal/jsonapi` serializer. `EntityQueryCompletionProvider` and
`StaticListCompletionProvider` follow the same path because they are example
implementations of the `PromptArgumentCompletionProvider` plugin type, not
part of the MCP protocol surface.

The module is unreleased (per `AGENTS.md`) so no backwards-compatibility
shim is introduced. Sites previously relying on these plugins being on by
default must explicitly enable `mcp_server_examples` after upgrading.

## Context

### Current State vs Target State

| Aspect | Current State | Target State | Why? |
| --- | --- | --- | --- |
| `src/Plugin/ResourceTemplate/ContentEntityResourceTemplate.php` | Core | `modules/mcp_server_examples/src/Plugin/ResourceTemplate/ContentEntityResourceTemplate.php` | Example implementation; carries the only JSON:API dep in core. |
| `src/Plugin/PromptArgumentCompletionProvider/EntityQueryCompletionProvider.php` | Core | `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/EntityQueryCompletionProvider.php` | Drupal-entity example; not part of MCP protocol surface. |
| `src/Plugin/PromptArgumentCompletionProvider/StaticListCompletionProvider.php` | Core | `modules/mcp_server_examples/src/Plugin/PromptArgumentCompletionProvider/StaticListCompletionProvider.php` | Template/example provider. |
| `drupal:jsonapi` in `mcp_server.info.yml` | Present (to be removed in phase 1) | Declared in `modules/mcp_server_examples/mcp_server_examples.info.yml` instead | Dependency follows the consumer. |
| Default plugin discovery | Core ships three concrete plugins out of the box | Core ships zero concrete plugins; enabling `mcp_server_examples` contributes them | Clean separation of plugin API surface from example implementations. |
| Resource template reference documentation | `references/resources/index.md` describes `ContentEntityResourceTemplate` inline | Reference moved / clearly marked as shipped by `mcp_server_examples` | Documentation must mirror the code location. |
| Completion provider reference documentation | `references/prompts/completion-providers.md` describes both completion providers as core | Documentation pointer updated to `mcp_server_examples` | Same. |
| `ResourceTemplateSystemTest` (kernel) | References `ContentEntityResourceTemplate` and relies on it being in core | Assertions about `ContentEntityResourceTemplate` run against the submodule-enabled path or move to the examples submodule's test tree | Tests must target whichever module actually owns the plugin. |
| `McpServerFunctionalTest` | May exercise resource template flows that implicitly rely on `ContentEntityResourceTemplate` | Rescoped to exercise only non-example, protocol-level behavior with a minimal test-only plugin in `mcp_server_test` | Core's functional test should prove core works without example plugins present. |
| `mcp_server_test` test fixture module | May reference moved plugin IDs (`entity_query`, `static_list`, etc.) | Fixtures that exercise example-plugin behavior depend on `mcp_server_examples`; generic fixtures stay submodule-agnostic | Fixtures must declare what they actually need. |
| `config/schema/mcp_server.schema.yml` | Contains schemas covering completion provider/resource template plugin config entries bound to the moved IDs | Plugin-specific schema entries tied to `entity_query` / `static_list` / content entity resource template move to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`; generic plugin-type schemas remain in core | Config schema lives with the code defining the keys. |

### Background

- Phase 1 of the milestone already removed `drupal:jsonapi` from core's
  `info.yml`. Moving `ContentEntityResourceTemplate` now is the action that
  makes that removal honest: after this phase, a grep for `jsonapi` / `JsonApi`
  anywhere under `web/modules/contrib/mcp_server/src/` returns zero matches.
  (One documentation-only mention in `ResourceTemplateInterface.php` — the
  text "e.g., ['jsonapi', 'views']" in a PHPDoc — is acceptable; it's illustrative
  of *any* module a plugin might require, not a dependency.)
- `ContentEntityResourceTemplate` uses `drupal/jsonapi` normalizers to
  serialize entities into the MCP resource payload. It is the sole file
  carrying that coupling.
- `EntityQueryCompletionProvider` uses core entity storage and access APIs —
  no external deps — but is still an opinionated example that doesn't belong
  in the protocol core.
- `StaticListCompletionProvider` is a trivial provider serving as a template
  for operators writing their own.
- Per the overview, this phase closes the milestone: after it ships, core's
  runtime responsibilities match the original work order's target shape —
  plugin managers + HTTP transport + STDIO transport + DB MCP session store +
  `McpAuthorizeCallEvent`. Everything else is layered on top via submodules
  or external modules.

## Architectural Approach

### Overall Topology

```mermaid
graph TB
  subgraph core["mcp_server (core)"]
    PM[Plugin managers + base classes + interfaces + attributes]
    FACT[McpServerFactory]
    HTTP[HTTP transport /_mcp]
    STDIO[STDIO transport Drush]
    SESS[DB MCP session store]
    AUTH[McpAuthorizeCallEvent]
    PROMPT[McpPromptConfig entity + settings]
  end

  subgraph examples["mcp_server_examples (new, opt-in)"]
    CRT[ContentEntityResourceTemplate plugin]
    EQC[EntityQueryCompletionProvider plugin]
    SLC[StaticListCompletionProvider plugin]
    ESCHEMA[plugin-specific config schema]
    ETESTS[Functional test for content entity resource]
  end

  subgraph ui["mcp_server_ui"]
    direction LR
    UINODE[admin UI]
  end

  subgraph bridge["mcp_server_tool_bridge"]
    direction LR
    BRNODE[Tool API bridge]
  end

  subgraph oauth["mcp_server_oauth"]
    direction LR
    OANODE[OAuth subscriber]
  end

  examples --> core
  ui --> core
  bridge --> core
  oauth --> core

  examples -. depends on .-> JSONAPI[drupal/jsonapi]
```

### Stage 1 — Create the submodule skeleton

**Objective**: Stand up `modules/mcp_server_examples/` as a valid Drupal module
that declares its own dependencies and lives under the main project's Composer
metadata.

Establish a minimal, installable skeleton before moving any code:

- `modules/mcp_server_examples/mcp_server_examples.info.yml`: declares name,
  type, package (`Custom`), `core_version_requirement: ^10 || ^11`, and
  dependencies `mcp_server:mcp_server` and `drupal:jsonapi`.
- `modules/mcp_server_examples/README.md`: short quick-start describing each
  plugin and how to enable the submodule.
- `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`:
  created empty (filled in Stage 3 when plugin-specific schema entries move
  over).
- `modules/mcp_server_examples/tests/src/` directory scaffolding for the
  functional test (populated in Stage 4).

No `composer.json` is required inside the submodule because `drupal/jsonapi`
ships with Drupal core. The main module's Composer metadata needs no
adjustment.

### Stage 2 — Relocate the three plugins

**Objective**: Move each plugin file to the submodule tree, re-namespace it,
and verify it is discovered by its plugin manager after the move.

For each of the three plugins:

- Move the source file to the mirror path under
  `modules/mcp_server_examples/src/Plugin/...`.
- Rewrite the PHP namespace from `Drupal\mcp_server\Plugin\...` to
  `Drupal\mcp_server_examples\Plugin\...`.
- Keep the attribute class references pointing at core
  (`Drupal\mcp_server\Attribute\ResourceTemplate`,
  `Drupal\mcp_server\Attribute\PromptArgumentCompletionProvider`) and the base
  classes / interfaces pointing at core — they remain in core.
- Keep plugin IDs (`entity_query`, `static_list`, and whatever
  `ContentEntityResourceTemplate` currently declares) stable so existing
  config entities and prompts keep working when the submodule is enabled.

After the moves, the core `src/Plugin/ResourceTemplate/` and
`src/Plugin/PromptArgumentCompletionProvider/` directories contain no concrete
plugin implementations. Empty directories may be removed; the plugin managers
continue to work because Drupal's namespace-scan discovery returns `[]` when
no plugins exist in the scanned namespace.

### Stage 3 — Relocate plugin-specific configuration schema

**Objective**: Move plugin-scoped schema keys out of core so core's schema
describes only the stable protocol surface.

Audit `config/schema/mcp_server.schema.yml` for entries keyed by the moved
plugin IDs (for example, `mcp_server.completion_provider.entity_query.*`,
`mcp_server.completion_provider.static_list.*`, or resource-template-specific
keys). Move those entries into
`modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml`.
Keep generic plugin-type schema entries (the shape every
`PromptArgumentCompletionProvider` or `ResourceTemplate` shares) in core.

### Stage 4 — Rescope tests

**Objective**: Preserve existing behavioral coverage while respecting the
per-module test-scoping rule from `AGENTS.md` (one Functional + one
FunctionalJavaScript test per module, one test method each).

Treat the examples submodule as its own test boundary:

- **Core functional test** (`tests/src/Functional/McpServerFunctionalTest.php`):
  remove assertions that depend on any of the three moved plugins being
  present. Re-verify the HTTP transport round-trip using the existing
  tool fixtures in `mcp_server_test` (which ship their own tool plugins)
  and, if needed, a minimal test-only resource template or completion
  provider added to `mcp_server_test`.
- **Examples functional test** (new, in
  `modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php`):
  enables `mcp_server` + `mcp_server_examples` and exercises
  `ContentEntityResourceTemplate` end-to-end — requests a resource URI
  matching the template, asserts a JSON:API-formatted payload comes back.
  The same test method may also assert discovery of the two completion
  providers via their plugin manager to keep the test count at one.
- **Kernel tests** that currently assert on these plugins
  (`ResourceTemplateSystemTest.php`, etc.): update their `$modules` array to
  enable `mcp_server_examples` when they need the moved plugin, or refactor
  them to use a test-only plugin inside `mcp_server_test` when they're
  really testing the plugin-type mechanics (not the specific example).
- **Test fixtures** under `tests/modules/mcp_server_test/`: audit
  `multi_provider_prompt.yml` and any other config pointing at `entity_query`
  / `static_list`. Either keep them and add `mcp_server_examples` to the test
  scenarios that install them, or swap them for test-only provider IDs
  registered inside `mcp_server_test`.

### Stage 5 — Information-discovery validation

**Objective**: Prove the separation works both ways — core alone ships no
example plugins, and enabling the submodule contributes them without other
surprises.

Concretely verify that with `mcp_server` alone,
`\Drupal::service('plugin.manager.mcp_server.resource_template')->getDefinitions()`
returns `[]` and the equivalent call on the completion provider manager also
returns `[]` (unless other contrib modules register plugins). Enabling
`mcp_server_examples` makes all three definitions appear. Disabling it again
returns both managers to the empty state.

### Stage 6 — Documentation alignment

**Objective**: Keep docs consistent with the new location so future
contributors don't go looking for the examples in core.

- `modules/mcp_server_examples/README.md`: quick-start per plugin, with the
  enable command (`drush en mcp_server_examples`) and one usage snippet each.
- `references/resources/index.md`: either move the
  `ContentEntityResourceTemplate` walkthrough into an
  `mcp_server_examples`-specific reference under the same tree, or clearly
  mark the existing section as "shipped by `mcp_server_examples`". The
  interface/base class walkthrough stays in core reference.
- `references/prompts/completion-providers.md`: same treatment for
  `EntityQueryCompletionProvider` and `StaticListCompletionProvider`.
- `README.md` (project root): update the "Modules" section to list all five
  modules (core + `mcp_server_ui`, `mcp_server_tool_bridge`,
  `mcp_server_oauth`, `mcp_server_examples`) with one-line descriptions.
- `AGENTS.md`: no dependency-list change needed (phase 1 already removed
  `jsonapi`); add a pointer mentioning that `ContentEntityResourceTemplate`
  now lives in the examples submodule so future agents grep in the right
  place.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Test fixtures silently break**: `multi_provider_prompt.yml` and any other
  `mcp_server_test` config that references `entity_query` / `static_list` will
  fail to install if neither `mcp_server_examples` nor a replacement provider
  is present.
  - **Mitigation**: Stage 4 explicitly audits fixtures. Either swap the
    provider IDs for test-only providers registered inside `mcp_server_test`,
    or add `mcp_server_examples` to the test scenarios that need them.

- **Plugin manager namespace scanning misses the submodule**: If the manager
  was registered with a non-standard discovery path, moving plugins to the
  submodule's expected namespace might not pick them up.
  - **Mitigation**: Both managers use standard attribute-based discovery
    (`AttributeClassDiscovery`), which follows module installation order.
    Enabling the submodule surfaces the plugins automatically; verify with
    Stage 5's `getDefinitions()` check.

- **Configuration schema gaps**: If plugin-specific schema stays in core but
  the plugin moves, sites with existing config entities using these plugins
  may produce schema-mismatch warnings under strict config validation.
  - **Mitigation**: Stage 3 explicitly relocates the schema entries to the
    submodule so they follow the plugin code.

</details>

<details>
<summary>Implementation Risks</summary>

- **Scope creep**: "Move plugins" invites tangential cleanups of the plugin
  managers, base classes, or interfaces.
  - **Mitigation**: This phase moves files and updates references. No
    refactors to the plugin manager, base class, or interface surface.
    Anything outside the move and the associated test/doc/schema
    follow-through is out of scope.

- **Per-module test-count rule**: The project's test philosophy allows only
  one Functional and one FunctionalJavaScript test per module, each with one
  test method.
  - **Mitigation**: The new
    `modules/mcp_server_examples/tests/src/Functional/` test uses a single
    test method that internally covers the content-entity resource round-trip
    and a discovery assertion for the two completion providers. Helper
    methods, not additional test methods, support that.

</details>

<details>
<summary>Integration Risks</summary>

- **Sites upgrading lose example plugins silently**: Existing sites that
  relied on `entity_query` / `static_list` / `ContentEntityResourceTemplate`
  being on by default will see broken prompts or resource lookups after the
  upgrade.
  - **Mitigation**: Module is unreleased and explicitly permits breaking
    changes. Release notes / CHANGELOG must call out that the three plugin
    IDs now require `drush en mcp_server_examples`. No code-level shim.

- **Documentation lag**: References that still describe the example plugins
  as living in core mislead new contributors and agent tools.
  - **Mitigation**: Stage 6 covers `references/resources/index.md`,
    `references/prompts/completion-providers.md`, and the root `README.md`.

</details>

## Success Criteria

### Primary Success Criteria

1. `modules/mcp_server_examples/mcp_server_examples.info.yml` exists with
   `dependencies: [mcp_server:mcp_server, drupal:jsonapi]` and is installable
   via `drush en mcp_server_examples`.
2. `grep -rE "jsonapi|JsonApi" web/modules/contrib/mcp_server/src/` returns
   zero matches that correspond to actual code dependencies (a lone
   illustrative PHPDoc reference in `ResourceTemplateInterface.php` is
   acceptable; no `use Drupal\jsonapi\...` statement remains anywhere in
   core).
3. Enabling only `mcp_server` yields empty `getDefinitions()` on both the
   resource template plugin manager and the completion provider plugin
   manager (barring other contrib modules).
4. Enabling `mcp_server_examples` makes `entity_query`, `static_list`, and
   the content-entity resource template definitions appear in their
   respective plugin managers.
5. A `resources/read` MCP request against a URI matching
   `ContentEntityResourceTemplate`'s pattern returns a JSON:API-formatted
   payload when the submodule is enabled, and a protocol error when it is
   disabled.
6. `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` and
   `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/`
   both pass.
7. `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
   and `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` pass
   without new errors from the move.

## Self Validation

Execute these concrete steps after implementation to prove the separation works:

1. **Fresh install without examples**: On a clean DDEV site, run
   `drush pmu mcp_server_examples -y || true` then
   `drush en mcp_server -y`. Run
   `drush php:eval "print_r(array_keys(\Drupal::service('plugin.manager.mcp_server.resource_template')->getDefinitions()));"`
   and confirm no `content_entity` (or whichever ID the template uses) key is
   present. Repeat for
   `plugin.manager.mcp_server.prompt_argument_completion_provider` and
   confirm `entity_query` / `static_list` are absent.
2. **Enable the examples submodule**: `drush en mcp_server_examples -y`.
   Re-run both `getDefinitions()` dumps and confirm all three plugin IDs now
   appear.
3. **End-to-end resource round-trip**: Create a content node, then issue an
   MCP `resources/read` JSON-RPC request via `curl -X POST /_mcp` for the
   URI matching `ContentEntityResourceTemplate`'s pattern (for example
   `drupal://entity/node/1`). Confirm the response body contains a JSON:API
   `data` envelope with the node's attributes.
4. **Negative round-trip**: `drush pmu mcp_server_examples -y`. Re-issue the
   same `resources/read` request. Confirm the response is a protocol error
   indicating unknown / unmatched resource URI.
5. **grep verification**:
   `grep -rE "^use Drupal\\\\jsonapi" web/modules/contrib/mcp_server/src/`
   returns zero results. `grep -r "ContentEntityResourceTemplate" web/modules/contrib/mcp_server/src/`
   returns zero results. `grep -r "EntityQueryCompletionProvider" web/modules/contrib/mcp_server/src/`
   and `grep -r "StaticListCompletionProvider" web/modules/contrib/mcp_server/src/`
   likewise return zero.
6. **Composer closure**:
   `cd /var/www/html && composer why drupal/jsonapi --no-dev` reports no
   `mcp_server` → `drupal/jsonapi` path (only `mcp_server_examples` → ...).
7. **Lint and static analysis**:
   `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
   and `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` both pass.
8. **Test suites**: Run
   `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` and
   `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/`.
   Both suites pass.
9. **STDIO smoke**: `drush mcp:serve` with an `initialize` JSON-RPC payload
   on stdin returns a handshake response whether or not
   `mcp_server_examples` is enabled.

## Documentation

- `modules/mcp_server_examples/README.md` (new): quick-start describing each
  example plugin and how to enable the submodule.
- `references/resources/index.md`: mark the
  `ContentEntityResourceTemplate` section as shipped by
  `mcp_server_examples`, or relocate the walkthrough under an examples-scoped
  subsection. Keep the `ResourceTemplateInterface` / `ResourceTemplateBase`
  walkthroughs in core.
- `references/prompts/completion-providers.md`: same treatment for
  `EntityQueryCompletionProvider` and `StaticListCompletionProvider`.
- `README.md` (project root): final "Modules" section lists core + all four
  bundled submodules (`mcp_server_ui`, `mcp_server_tool_bridge`,
  `mcp_server_oauth`, `mcp_server_examples`).
- `AGENTS.md`: add an entry under the architecture-reference section noting
  that `ContentEntityResourceTemplate` and the two completion providers now
  live in `modules/mcp_server_examples/`, so future agent lookups find the
  right code.

## Resource Requirements

### Development Skills

- Drupal 11 module scaffolding (`.info.yml`, config schema, submodule
  conventions).
- Drupal plugin system — attribute-based discovery and namespace conventions.
- `drupal/jsonapi` serializer surface (to keep `ContentEntityResourceTemplate`
  working across the move).
- PHPUnit functional and kernel test authoring, including Drupal's
  `BrowserTestBase` for functional tests that hit `/_mcp`.

### Technical Infrastructure

- Local DDEV environment (already present).
- PHPUnit, PHPCS (Drupal + DrupalPractice), PHPStan (already wired).
- `drush` for module enable/disable and for the STDIO smoke check.

## Integration Strategy

This phase closes the modularization milestone. It depends on phases 1–4 being
in place:

- Phase 1 must have removed `drupal:jsonapi` from core's `info.yml` so the
  dependency can be re-declared inside the new submodule.
- Phases 2–4 introduced the submodule pattern (`mcp_server_ui`,
  `mcp_server_tool_bridge`, `mcp_server_oauth`) whose directory layout,
  test-scaffolding style, and `composer.json` conventions this phase mirrors.

After this phase ships, the core module matches the original milestone's
target: plugin managers + HTTP + STDIO transports + MCP session persistence
+ the pluggable auth event. All feature layers ship as bundled submodules or
external modules.

## Notes

- Empty core plugin directories (e.g., `src/Plugin/ResourceTemplate/`,
  `src/Plugin/PromptArgumentCompletionProvider/`) can be deleted once the
  moves are complete — Drupal plugin discovery returns `[]` when the scanned
  namespace is absent.
- Plugin IDs (`entity_query`, `static_list`, and whatever ID
  `ContentEntityResourceTemplate` declares) stay stable across the move so
  existing `McpPromptConfig` entries that reference these providers keep
  working once the submodule is enabled.
- The single documentation-style reference to `'jsonapi'` inside
  `ResourceTemplateInterface.php`'s PHPDoc (`"e.g., ['jsonapi', 'views']"`)
  is illustrative, not a dependency. No code change to that file is required
  by this phase.

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### Dependency Diagram

```mermaid
graph TD
    001[Task 01: Create submodule skeleton] --> 002[Task 02: Relocate plugins]
    002 --> 003[Task 03: Relocate config schema]
    002 --> 004[Task 04: Rescope tests and fixtures]
    003 --> 004
    002 --> 005[Task 05: Create examples functional test]
    003 --> 005
    002 --> 006[Task 06: Documentation alignment]
```

### ✅ Phase 1: Submodule Scaffolding
**Parallel Tasks:**
- ✔️ Task 01: Create `mcp_server_examples` submodule skeleton

### ✅ Phase 2: Plugin Relocation
**Parallel Tasks:**
- ✔️ Task 02: Relocate the three plugin implementations (depends on: 01)

### Phase 3: Schema and Tests
**Parallel Tasks:**
- Task 03: Relocate plugin-specific config schema (depends on: 02)
- Task 05: Create examples functional test (depends on: 02, 03 — can start structure after 02, finalize after 03)
- Task 06: Documentation alignment (depends on: 02)

### Phase 4: Core Test Rescoping
**Parallel Tasks:**
- Task 04: Rescope core tests and update fixtures (depends on: 02, 03)

### Post-phase Actions
- Run full test suite: `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` and `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/`
- Run linting: `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
- Run static analysis: `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
- Verify grep for jsonapi/plugin classes in core src returns zero code dependencies

### Execution Summary
- Total Phases: 4
- Total Tasks: 6
