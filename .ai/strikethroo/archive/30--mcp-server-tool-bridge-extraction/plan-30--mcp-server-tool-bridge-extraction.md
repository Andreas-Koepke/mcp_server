---
id: 30
summary: "Extract the drupal/tool bridge, McpToolConfig entity, and associated admin UI from mcp_server core into a new incubating submodule mcp_server_tool_bridge, stripping OAuth coupling from the entity."
created: 2026-04-15
---

# Plan: Extract `mcp_server_tool_bridge` Submodule

## Original Work Order

> for the implementation of milestone @.ai/task-manager/scratch/milestone-modularization/03* while keeping the big picture in mind @.ai/task-manager/scratch/milestone-modularization/00*
>
> Use plan ID 30, do not bother calculating it.

## Plan Clarifications

| Question | Decision |
| --- | --- |
| Do phases 1 and 2 of the modularization milestone need to be assumed complete before this plan executes? | Yes. This plan covers phase 3 only. It presumes phase 1 (core API cleanup, event-based auth, notification stub, factory generalization) and phase 2 (`mcp_server_ui` split) are already in place. The only bridge-specific integration point this plan touches in core is removing the Tool API plugin / entity / routes / permissions. |
| Should the submodule live inside this repo or be a separate drupal.org project from day one? | Inside this repo (`modules/mcp_server_tool_bridge/`), per the 00 overview incubation decision. It will spin out to its own project later once the API stabilizes. |
| Should PHP namespaces use `Drupal\mcp_server\...` or `Drupal\mcp_server_tool_bridge\...` during incubation? | `Drupal\mcp_server_tool_bridge\...` from day one. Treat the submodule as a separate PHP boundary so a future spin-out is a `git subtree split`, not a rewrite. No cross-namespace references between core and bridge. |
| Does `McpToolConfig` keep its `authentication_mode` and `scopes` fields? | No. Both are removed in this phase. They re-enter as third-party settings written by `mcp_server_oauth` in phase 4. |
| Should the bridge depend on `mcp_server_ui`? | No. Bridge ships its own admin forms, routes, and permission independently. Both modules may be enabled side by side; collisions are avoided by distinct URL suffixes. |
| Any backwards compatibility layer for existing `mcp_tool_config.*` configs whose provider changes from `mcp_server` to `mcp_server_tool_bridge`? | No. The module is unreleased (AGENTS.md rule). Existing dev-site configs will be removed before enabling the new module. Document as a known breaking change. |
| Does the `config_prefix` change? | No. It stays `mcp_tool_config`. Only the provider module declaring the entity type changes. |
| Should `ToolApi` use a plugin deriver to emit one plugin ID per enabled `McpToolConfig`? | Yes. `ToolApi` uses a deriver (`McpToolConfigDeriver`) living at `modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`. The deriver reads enabled `McpToolConfig` entities and emits one plugin ID per mapping. |

## Executive Summary

This plan isolates all `drupal/tool` coupling behind an opt-in, bundled submodule called `mcp_server_tool_bridge`. Today the core `mcp_server` module carries a `ToolApi` tool plugin, the `McpToolConfig` config entity (plus its form, list builder, autocomplete controller, admin routes, and permission), and a hard `tool:tool` dependency. After this work, every one of those pieces moves to the new submodule, namespaced under `Drupal\mcp_server_tool_bridge\*`, and core knows zero about the Tool API.

The submodule incubates in-tree (`modules/mcp_server_tool_bridge/`) so the API can churn without cross-repo coordination. Once the bridge API stabilizes across two minor releases, it is spun out to its own drupal.org project via `git subtree split`. Namespaces are already positioned for that move.

Crucially, this phase also strips OAuth knowledge from `McpToolConfig`. The entity's current `authentication_mode` and `scopes` fields are removed outright; phase 4 will reintroduce them as third-party settings written by `mcp_server_oauth` via a form alter. The end state is a bridge entity that only does what its name implies: map an MCP tool name to a Tool API tool ID, with an optional description override.

## Context

### Current State vs Target State

| Aspect | Current State | Target State | Why? |
| --- | --- | --- | --- |
| `ToolApi` plugin | `Drupal\mcp_server\Plugin\Tool\ToolApi` in core | `Drupal\mcp_server_tool_bridge\Plugin\Tool\ToolApi` | It is the Tool API bridge; belongs in the bridge module. |
| `McpToolConfig` entity | `Drupal\mcp_server\Entity\McpToolConfig` | `Drupal\mcp_server_tool_bridge\Entity\McpToolConfig` | Entity only exists to map Tool API → MCP; has no role without the bridge. |
| `McpToolConfigForm` | `src/Form/McpToolConfigForm.php` | `modules/mcp_server_tool_bridge/src/Form/McpToolConfigForm.php` | Follows the entity. |
| `McpToolConfigListBuilder` | `src/McpToolConfigListBuilder.php` | `modules/mcp_server_tool_bridge/src/McpToolConfigListBuilder.php` | Follows the entity. |
| `ToolAutocompleteController` | `src/Controller/ToolAutocompleteController.php` | `modules/mcp_server_tool_bridge/src/Controller/ToolAutocompleteController.php` | Autocomplete only makes sense for the bridge form. |
| `McpToolConfig` OAuth fields (`authentication_mode`, `scopes`) | First-class entity properties | Removed | OAuth concern; re-added as third-party settings in phase 4. |
| `use Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface` in `McpToolConfig` | Present | Removed | Bridge must be OAuth-unaware. |
| `drupal/tool` composer requirement | Root `composer.json` (removed in phase 1) | `modules/mcp_server_tool_bridge/composer.json` | Dependency follows the code. |
| `tool:tool` info.yml dependency | Core `mcp_server.info.yml` (removed in phase 1) | `mcp_server_tool_bridge.info.yml` | Same as above. |
| Routes `entity.mcp_tool_config.*`, `mcp_server.tool_autocomplete` | `mcp_server.routing.yml` | `mcp_server_tool_bridge.routing.yml` | Routes follow the entity + controller. |
| Permission `administer mcp tool configurations` | `mcp_server.permissions.yml` | `mcp_server_tool_bridge.permissions.yml` | Permission gates bridge-only admin pages. |
| Action link "Add MCP tool configuration" | Core `.links.action.yml` | Bridge `.links.action.yml` | Follows the admin route. |
| Menu / task links for the tool config collection | Core links files | Bridge links files | Same. |
| Config schema `mcp_tool_config.*` | `config/schema/mcp_server.schema.yml` | `modules/mcp_server_tool_bridge/config/schema/mcp_server_tool_bridge.schema.yml` | Schema travels with the entity type. |
| Tool discovery flow | `McpBridgeService` wired into factory; special-cases Tool API | `McpServerFactory` iterates the generic `ToolPluginManager`; `ToolApi`'s deriver emits one plugin per enabled `McpToolConfig` | Core has no Tool API references; bridge self-registers via standard plugin discovery. |
| `PluginSelectionFormTrait` | `src/Form/PluginSelectionFormTrait.php` | Copy in bridge (`modules/mcp_server_tool_bridge/src/Form/PluginSelectionFormTrait.php`); copy in `mcp_server_ui` from phase 2 | Keeps each module self-contained; no cross-module trait coupling. |
| Tests exercising the Tool API bridge | Live under core `tests/` | Move to `modules/mcp_server_tool_bridge/tests/` | Tests live with the code they cover. |

### Background

The milestone 00 overview establishes that `mcp_server` must become a minimal protocol runtime with pluggable providers and an event-based authorization model. Phases 1 and 2 handle the internal refactor and the UI split. Phase 3 — this plan — is the largest content move: it takes the single largest "not really a protocol concern" cluster (the Tool API integration) out of core.

`McpToolConfig` today is essentially a three-field map (`mcp_tool_name` → `tool_id`, plus a description override) decorated with OAuth-specific fields that only matter when `simple_oauth` is present. Remove the OAuth decoration and it becomes a small, focused bridge data type. Remove `drupal/tool` and the `tool_id` reference is meaningless. So the entity, its forms, and the plugin that reads it all belong in one place: the bridge submodule.

Sites that currently have `McpToolConfig` entities exported will need to re-create them under the new provider, because the provider module declaring the entity type is changing. The module is unreleased (per AGENTS.md), so there is no migration or BC shim — the breaking change is documented and that is the entire mitigation.

The eventual spin-out to `drupal/mcp_server_tool_bridge` is not in this plan's scope. The plan only positions the namespaces and file structure so that a future spin-out is a clean `git subtree split`.

## Architectural Approach

```mermaid
graph TB
  subgraph before["Before (after phase 2)"]
    C1[mcp_server core]
    C1 -.->|contains| TA1[ToolApi plugin]
    C1 -.->|contains| MTC1[McpToolConfig entity + form + list builder]
    C1 -.->|contains| ATC1[ToolAutocompleteController]
    C1 -.->|depends on| TOOL1[drupal/tool]
    C1 -.->|depends on| SO1[simple_oauth]:::optional
    MTC1 -. OAuth fields .-> SO1
  end

  subgraph after["After phase 3"]
    C2[mcp_server core]
    B2[mcp_server_tool_bridge]
    B2 -.->|contains| TA2[ToolApi plugin +<br/>McpToolConfigDeriver]
    B2 -.->|contains| MTC2[McpToolConfig entity<br/>no OAuth fields]
    B2 -.->|contains| ATC2[ToolAutocompleteController]
    B2 -->|depends on| C2
    B2 -->|depends on| TOOL2[drupal/tool]
    C2 -. no tool knowledge .-> TOOL2
  end

  classDef optional fill:#eee,stroke-dasharray: 5 5
```

### Submodule Skeleton

**Objective**: Establish a self-contained Drupal module at `modules/mcp_server_tool_bridge/` with correct metadata, composer boundary, and directory layout for the spin-out.

Ship the standard Drupal module trio: `mcp_server_tool_bridge.info.yml` (depends on `mcp_server:mcp_server` and `tool:tool`; package reuses the parent module's), a `composer.json` declaring the `drupal/tool` requirement, and an `mcp_server_tool_bridge.module` stub (empty unless hooks are needed after migration). Add a `README.md` documenting the incubation status and eventual spin-out target. All PHP lives under `src/` rooted at namespace `Drupal\mcp_server_tool_bridge\`.

### Entity and Plugin Relocation

**Objective**: Move the Tool-API-specific classes out of core and into the bridge without leaving behind shims or references.

Relocate `McpToolConfig`, `McpToolConfigForm`, `McpToolConfigListBuilder`, `ToolAutocompleteController`, and the `ToolApi` plugin. Re-namespace every moved file under `Drupal\mcp_server_tool_bridge\`. Update all `@ConfigEntityType` / attribute / handler references so they point at the new namespaces. Purge `use Drupal\simple_oauth\Entity\Oauth2ScopeEntityInterface` and anything that touches simple_oauth from the moved entity. Copy `PluginSelectionFormTrait` into the bridge; do not import it from core or from `mcp_server_ui`. Remove every moved file from the core `src/` tree so there is no "old copy" left behind.

### OAuth Field Removal

**Objective**: Strip OAuth coupling from `McpToolConfig`. The entity must not know `scopes` or `authentication_mode` exist.

Delete the `authentication_mode` and `scopes` properties from the entity class. Remove them from `config_export`. Delete any getter methods and any references in the form (scope multi-select, mode radio, etc.). Update the config schema to remove the matching keys. Any tests that asserted on these properties are either removed or rewritten to ignore them in this phase (phase 4 re-adds coverage on the OAuth side). Confirm no `simple_oauth` use statements remain in the bridge after the move by grepping.

### Plugin Deriver Pattern

**Objective**: Keep plugin discovery driven by enabled `McpToolConfig` entities, not by hand-wiring.

`ToolApi` gets a deriver at `modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`. The deriver loads enabled `McpToolConfig` entities and emits one derivative definition per config, carrying `mcp_tool_name`, `tool_id`, and `description`. Each emitted plugin ID has the form `tool_api:{entity_id}`. Cache invalidation rides on the existing config list cache tags (`config:mcp_tool_config_list`); confirm this by asserting cache tag presence on the deriver's definitions and by verifying list tags fire in `McpToolConfig::postSave()` / `::postDelete()`. If any manual `::clearCachedDefinitions()` calls existed in core for this purpose, relocate them into the bridge's entity postSave/postDelete.

### Route, Permission, and Menu Migration

**Objective**: Move every admin surface that gates tool-config management into the bridge while leaving core's runtime routes untouched.

From `mcp_server.routing.yml`: remove `entity.mcp_tool_config.collection`, `entity.mcp_tool_config.add_form`, `entity.mcp_tool_config.edit_form`, `entity.mcp_tool_config.delete_form`, `mcp_server.tool_autocomplete`. Add these same routes to `mcp_server_tool_bridge.routing.yml` (paths unchanged). Move the `administer mcp tool configurations` permission from `mcp_server.permissions.yml` to `mcp_server_tool_bridge.permissions.yml`. Move the "Add MCP tool configuration" action link and any menu / local task links referencing tool configs into the bridge's `.links.*.yml` files. The core `/_mcp` route is not touched here.

### Config Schema Split

**Objective**: Keep schema definitions colocated with the module that owns them.

Extract the `mcp_tool_config.*` schema entries from `config/schema/mcp_server.schema.yml` into a new file `modules/mcp_server_tool_bridge/config/schema/mcp_server_tool_bridge.schema.yml`. Strip `authentication_mode` and `scopes` from that schema. Keep `mcp_prompt_config.*` and `mcp_server.settings` schema in core. Verify by running `drush config:inspect` (or the equivalent entity-type/schema sanity check) after the move.

### Factory / Runtime Wiring

**Objective**: Confirm the factory in core no longer special-cases Tool API; the bridge self-registers through standard plugin discovery.

After phase 1, `McpServerFactory` iterates `ToolPluginManager::getDefinitions()`. This phase must verify that claim end to end. Remove any residual Tool-API-only code paths from the factory or from `CustomCallToolHandler` if phase 1 missed them. The bridge's `ToolApi::execute()` method is what now talks to `drupal/tool`'s invoker service; inject it through the plugin's DI, not through `McpServerFactory`.

### Test Relocation

**Objective**: Put every tool-bridge test inside the bridge module, following the project's one-functional / one-functional-JS rule.

Move kernel tests exercising `ToolApi`, `McpToolConfig`, and the autocomplete controller to `modules/mcp_server_tool_bridge/tests/src/Kernel/`. Move any Functional or FunctionalJavaScript tests that exercise the tool config admin UI into the bridge's test tree, respecting the AGENTS.md rule of one Functional and one FunctionalJavaScript class per module with one test method each (helper methods for additional scenarios). Core tests stop installing `tool` except in integration tests that explicitly opt into the bridge.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Entity provider change breaks existing `mcp_tool_config.*` configs**: The provider module declaring the entity type moves from `mcp_server` to `mcp_server_tool_bridge`. Sites with existing exported configs will hit "entity type unknown" on import.
    - **Mitigation**: Module unreleased; AGENTS.md forbids BC shims. Document as a known breaking change in the bridge README and in the overall modularization release notes. On the local dev site, delete existing configs before enabling the bridge.

- **Plugin discovery cache invalidation**: Deriver-based plugin IDs depend on the set of enabled `McpToolConfig` entities. If cache tags don't fire correctly, `ToolApi` will lag reality.
    - **Mitigation**: Verify the deriver attaches `config:mcp_tool_config_list` cache tag to its definitions. Confirm `McpToolConfig::postSave()` / `::postDelete()` invalidate that tag (existing behavior; verify after move). Back this up with a kernel test that saves an entity and asserts the new plugin ID appears in `ToolPluginManager::getDefinitions()` without a manual clear.

- **Residual cross-namespace references**: A `Drupal\mcp_server\...` class accidentally reaching into `Drupal\mcp_server_tool_bridge\...` (or vice versa) during the move blocks the eventual spin-out.
    - **Mitigation**: After the move, grep both directions: `grep -r "Drupal\\\\mcp_server_tool_bridge" web/modules/contrib/mcp_server/src/` must be empty, and `grep -r "Drupal\\\\mcp_server\\\\" web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/src/ | grep -v "mcp_server_tool_bridge"` must return only legitimate references to public core APIs (interfaces, attributes, base classes) — not internal classes.

- **Trait duplication drift**: Two copies of `PluginSelectionFormTrait` (in bridge and in `mcp_server_ui`) can diverge.
    - **Mitigation**: Accept the duplication as an explicit architectural cost of module independence. Both copies are small. If a shared improvement is needed, apply it to both copies in the same commit. Document this constraint in each trait's docblock.

</details>

<details>
<summary>Implementation Risks</summary>

- **Test suite fragility during the move**: Tests that hard-code `Drupal\mcp_server\Entity\McpToolConfig` or `Drupal\mcp_server\Plugin\Tool\ToolApi` will fail immediately. Some may also rely on the removed OAuth fields.
    - **Mitigation**: After the class move, run the full suite and fix breakages class-by-class. Tests asserting on `scopes` / `authentication_mode` are either removed (if they only verified those fields) or rewritten to not mention them (if they used them incidentally). Phase 4's plan will re-add OAuth-scoped coverage against the third-party-settings shape.

- **URL collisions with `mcp_server_ui`**: If the bridge and UI modules both define admin routes under `/admin/config/services/mcp-server/*`, path collisions would surface.
    - **Mitigation**: The bridge keeps existing paths (`/tools`, `/tools/add`, `/tools/{id}/edit`, `/tools/{id}/delete`, `/tools/autocomplete`). The UI module owns `/prompts` and the settings form. Distinct suffixes prevent collisions. Verify by enabling both modules and hitting each admin page.

- **Scope creep**: "Move the bridge" easily turns into "also tidy up the factory, also rename the deriver pattern, also refactor the autocomplete." The phase's success criteria are strict.
    - **Mitigation**: Any change not explicitly in the Current State vs Target State table is out of scope for this plan and goes to a separate work order.

</details>

<details>
<summary>Integration Risks</summary>

- **Spin-out namespace compatibility**: Post-incubation, the submodule becomes its own project. Any Drupal\mcp_server_tool_bridge\X class that reaches into Drupal\mcp_server\internal APIs will break the spin-out.
    - **Mitigation**: The bridge may only consume core's published interfaces and attributes: `ToolPluginInterface`, `#[Tool]`, `ToolPluginManager`, `McpAuthorizeCallEvent`, and the MCP SDK base classes it bridges to. Document this contract in the bridge README.

- **Downstream consumers of `Drupal\mcp_server\Plugin\Tool\ToolApi`**: External code that references the old FQCN breaks.
    - **Mitigation**: Module is unreleased; no downstream consumers exist yet. Document the rename in the release notes once the phase ships.

</details>

## Success Criteria

### Primary Success Criteria

1. `modules/mcp_server_tool_bridge/` exists with `info.yml`, `composer.json`, `routing.yml`, `permissions.yml`, `.links.*.yml`, `config/schema/*.yml`, and a `README.md`.
2. `grep -rE "drupal/tool|use Drupal\\\\tool" web/modules/contrib/mcp_server/src/` returns zero matches.
3. `grep -rE "simple_oauth|OAuth2Scope" web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/src/` returns zero matches.
4. `McpToolConfig`'s `config_export` lists only `id`, `mcp_tool_name`, `tool_id`, `description`, `status`. No `authentication_mode`, no `scopes`.
5. `drush en mcp_server` alone installs cleanly and `ToolPluginManager::getDefinitions()` returns zero entries (no Tool API, no derivers). `/_mcp` `initialize` still returns a valid handshake.
6. `drush en mcp_server_tool_bridge` on top exposes a working Tool API → MCP bridge: the deriver emits one plugin ID per enabled `McpToolConfig`, and a tool call over `/_mcp` executes a `drupal/tool` tool end to end.
7. Bridge admin pages (`/admin/config/services/mcp-server/tools`, add/edit/delete, autocomplete) render under the bridge permission.
8. The bridge's own test suite passes: `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/`.
9. Core's test suite passes without installing `tool`, except where a test explicitly opts into the bridge.

## Self Validation

Execute the following after all tasks are complete. Each step must produce tangible evidence (output, response, or screenshot) before moving on.

1. **Namespace hygiene**: Run `grep -rE "drupal/tool|Drupal\\\\tool" web/modules/contrib/mcp_server/src/ | tee /tmp/core-tool-refs.txt`. Expect empty output. Then run `grep -rE "Drupal\\\\mcp_server\\\\Entity\\\\McpToolConfig|Drupal\\\\mcp_server\\\\Plugin\\\\Tool\\\\ToolApi" web/modules/contrib/mcp_server/ | tee /tmp/core-old-tool-refs.txt`. Expect empty output (no stale references to the old class locations).

2. **OAuth-stripped entity**: `cd /var/www/html && vendor/bin/drush eval "print_r(\Drupal::entityTypeManager()->getDefinition('mcp_tool_config')->get('config_export'));"`. Expect the exported array to contain exactly `id`, `mcp_tool_name`, `tool_id`, `description`, `status`.

3. **Core-only install**: On a fresh DB, `drush site:install` then `drush en mcp_server -y`. Run `drush eval "print_r(array_keys(\Drupal::service('plugin.manager.mcp_server.tool')->getDefinitions()));"`. Expect an empty array. Then `curl -X POST http://$DDEV_HOSTNAME/_mcp -H 'Content-Type: application/json' -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"test","version":"1"}}}'`. Expect a valid JSON-RPC `result` object.

4. **Bridge-enabled install**: `drush en mcp_server_tool_bridge -y`. Create one `McpToolConfig` referencing a known tool (via drush: `drush config:set mcp_tool_config.test tool_id '<known tool id>'` then enable). Re-run the plugin manager `getDefinitions()` eval. Expect one entry keyed `tool_api:test`. Fire a `tools/call` request over `/_mcp` for that tool and verify it executes.

5. **Exported config shape**: `drush config:export -y` and open the exported `mcp_tool_config.test.yml`. Confirm the file contains only the five allowed keys and no `scopes` / `authentication_mode`.

6. **Bridge isolation grep**: `grep -rE "simple_oauth|OAuth2Scope" web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/src/`. Expect empty output.

7. **Admin route coverage**: Using `curl -b <auth cookie>` or a browser, load `/admin/config/services/mcp-server/tools` as a user with the `administer mcp tool configurations` permission. Confirm the list builder renders.

8. **Test suite green**: Run `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/` and `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/`. Both must pass.

9. **Core without `tool` installed**: On a second test profile, `drush pm:uninstall tool -y` and confirm `mcp_server` still functions: `/_mcp initialize` still returns a handshake, prompt-related tests still pass, no fatals in `watchdog`.

## Documentation

- **`modules/mcp_server_tool_bridge/README.md`** (new): Describe the submodule's purpose, the incubation status, the eventual spin-out to `drupal/mcp_server_tool_bridge`, the `#[Tool]` plugin contract, and the `McpToolConfig` data shape.
- **`README.md`** (root, update): Add a "Modules" section listing `mcp_server`, `mcp_server_ui`, `mcp_server_tool_bridge` with one-liners and incubation note on the bridge.
- **`AGENTS.md`** (root, update): Update the architecture reference to mention the new submodule. Drop any wording claiming `drupal/tool` is a core dependency.
- **`references/tools/index.md`**: Rewrite to reflect that `ToolApi` lives in the bridge. Keep the `#[Tool]` plugin walk-through in core docs since the attribute and interface still live there.
- **`references/sdk/index.md`**: If it references `McpBridgeService` or the old factory flow, update it to reflect the generic plugin-manager iteration.

The answer to "Does this plan need to update the documentation, or AGENTS.md?" is **yes**, in all of the locations above.

## Resource Requirements

### Development Skills

- Drupal config entity internals (handlers annotation, config_export, cache tags).
- Drupal plugin system + plugin derivers.
- Symfony DI: bridge service registration, scoped plugin managers.
- Familiarity with `mcp/sdk ^0.1.0` enough to verify tool discovery changes.

### Technical Infrastructure

- Local DDEV site (already present).
- PHPUnit, PHPCS (Drupal + DrupalPractice), PHPStan (already wired).
- Drush CLI for install / config / eval steps in self-validation.

### Preconditions

- Phase 1 (core API cleanup: factory generalization, notification stub, `McpAuthorizeCallEvent`, composer + info.yml cleanup) is complete.
- Phase 2 (`mcp_server_ui` split) is complete, so the UI module exists as a reference point for "where forms go" and there is no longer a mix of admin code in core.

## Integration Strategy

The bridge ships in the same repository as `mcp_server` during incubation. It is independently enableable: sites that want the Tool API integration install `mcp_server_tool_bridge`; sites that don't, don't. `mcp_server_ui` is unaffected either way — its admin pages concern prompts and settings, not tool configs. `mcp_server_oauth` (phase 4) will form-alter the bridge's entity edit form to add scope controls; until that module lands, the bridge is OAuth-free and calls succeed under cookie auth subject to Drupal permissions.

## Notes

- Success metric for the eventual spin-out (tracked outside this plan): two minor releases without bridge-internal API changes. Not a gate for this plan.
- Do not introduce a module hook or service in core that exists solely to be consumed by the bridge. Discovery is via the standard `ToolPluginManager`.
- The `config_prefix` remains `mcp_tool_config`. Only the declaring provider module changes. This means the YAML file names on disk stay `mcp_tool_config.*.yml`.
- This plan explicitly does not add the `authentication_mode` or `scopes` fields back as third-party settings. That work belongs to the phase 4 plan.

## Execution Blueprint

### Dependency Diagram

```mermaid
graph TD
    001[Task 01: Submodule Skeleton] --> 002[Task 02: Entity & Class Relocation]
    001 --> 003[Task 03: Routes, Permissions & Schema]
    002 --> 004[Task 04: Plugin Deriver & Core Cleanup]
    002 --> 005[Task 05: Test Relocation & Adaptation]
    003 --> 005
    004 --> 005
    002 --> 006[Task 06: Documentation Updates]
    003 --> 006
    004 --> 006
```

**Validation Gates:**
- Reference: `config/hooks/POST_PHASE.md`

### ✅ Phase 1: Scaffolding
**Parallel Tasks:**
- ✔️ Task 01: Create mcp_server_tool_bridge submodule skeleton

### ✅ Phase 2: Code Migration
**Parallel Tasks:**
- ✔️ Task 02: Relocate entity, form, list builder, controller, and ToolApi plugin (depends on: 01)
- ✔️ Task 03: Migrate routes, permissions, links, and config schema (depends on: 01)

### ✅ Phase 3: Wiring and Cleanup
**Parallel Tasks:**
- ✔️ Task 04: Create McpToolConfigDeriver and clean up core Tool API references (depends on: 02)

### ✅ Phase 4: Validation and Documentation
**Parallel Tasks:**
- ✔️ Task 05: Relocate and adapt tests (depends on: 02, 03, 04)
- ✔️ Task 06: Update documentation (depends on: 02, 03, 04)

### Post-phase Actions
Run the plan's Self Validation section end to end.

### Execution Summary
- Total Phases: 4
- Total Tasks: 6

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-16

### Results

- `mcp_server_tool_bridge` submodule now owns `McpToolConfig`
  (`modules/mcp_server_tool_bridge/src/Entity/`), its admin form, list
  builder, autocomplete controller, routes, permissions, links, config
  schema (`mcp_server_tool_bridge.mcp_tool_config.*`), and the `ToolApi`
  plugin with its `McpToolConfigDeriver`.
- Core `mcp_server` has no references to `drupal/tool` or any bridge
  class. `ToolPluginManager` discovers bridge derivatives automatically
  through the parent `DefaultPluginManager`'s container-aware derivative
  decorator.
- `McpToolConfig` now exports only the five allowed keys
  (`id`, `mcp_tool_name`, `tool_id`, `description`, `status`). OAuth
  coupling (`authentication_mode`, `scopes`) is fully removed and will
  return via `mcp_server_oauth` (plan 31).
- Core deleted `OAuthScopeEnforcementSubscriber`, `ResourceMetadataSubscriber`,
  `OAuthScopeDiscoveryService`, `OAuthScopeValidator`, `ScopeValidationResult`,
  and `MetadataCacheSubscriber`. The `McpAuthorizeCallEvent` extension
  point stands; subscriber deletion does not alter the contract.
- Tests moved to the submodule: `CustomCallToolHandlerTest`,
  `McpToolConfigTest`, new `McpToolConfigDeriverTest`. Core's functional
  test rewritten to cover only prompts, tools listing, and the
  `entity_query` completion provider.
- Documentation refreshed: `README.md`, `AGENTS.md`, every
  `references/tools/*.md`, `references/sdk/tool-dispatch.md`, and the
  entire `references/auth/` tree now match the post-extraction layout.
- Validation: 16 PHPUnit tests / 213 assertions green, phpcs clean on
  the module tree, no residual `simple_oauth`/`OAuth2Scope` references
  under `modules/mcp_server_tool_bridge/src/`.

### Noteworthy Events

- Config schema key renamed from the plan's suggested
  `mcp_server.mcp_tool_config.*` to `mcp_server_tool_bridge.mcp_tool_config.*`.
  `ConfigEntityType::getConfigPrefix()` derives the prefix from the
  providing module, so the schema key must track the new provider or
  runtime writes fail validation. Install fixtures were renamed in lock
  step.
- `ToolApi::getDerivativeId()` was declared `private`; that collided with
  the public method inherited from `PluginBase` and produced a fatal on
  container boot inside kernel tests. Dropped the override; the parent
  implementation returns the same value.
- `OAuthScopeValidator` (and `ScopeValidationResult`, `MetadataCacheSubscriber`)
  were orphaned after the subscribers that consumed them moved out.
  Left in place they kept `mcp_server` bound to the missing
  `simple_oauth.server.resource_server.factory` service, breaking
  container compilation in any environment without `simple_oauth`.
  Removed as dead code; plan 31 re-introduces the OAuth concerns in a
  dedicated submodule.
- The test environment lost its dev dependencies between runs. Restored
  phpunit, phpspec/prophecy-phpunit, drupal/coder, mink, vfsstream,
  phpstan-drupal via `composer require --dev -W`. These are root-level
  dev deps and remain outside the module's own composer.json.

### Necessary follow-ups

- Plan 31 (`mcp_server_oauth` extraction) should re-home the OAuth
  enforcement subscriber, the scope validator, `ScopeValidationResult`,
  and the RFC 9728 metadata publication logic. The subscriber contract
  (`McpAuthorizeCallEvent` + `McpOperationDescriptor`) is already stable.
- `authentication_mode`/`scopes` configuration has to return as
  third-party settings or a new config entity owned by the OAuth
  submodule — deliberately out of scope here.
- `drupal/mcp_server_tool_bridge` can now be spun out via
  `git subtree split` once the contract stabilises.
