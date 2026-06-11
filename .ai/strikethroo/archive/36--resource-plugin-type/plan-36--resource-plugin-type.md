---
id: 36
summary: "Introduce a concrete Resource plugin type alongside the existing ResourceTemplate plugins, exposing discoverable resources (e.g. list of content types) via resources/list, with admin UI parity and a ContentTypeList example in mcp_server_examples"
created: 2026-04-19
---

# Plan: Resource Plugin Type (`#[ResourceProvider]`)

## Original Work Order

> to solve https://www.drupal.org/project/mcp_server/issues/3566499

Issue body (for context):

> **Problem/Motivation:** Allow defining resources
>
> **Proposed resolution:** New plugin that returns data. For example it allows listing the content types on a site that can then be fetched from a resource template

## Plan Clarifications

| Question | Answer |
|----------|--------|
| Scope: new plugin type or refactor existing? | Add a new plugin type for concrete resources. The existing `ResourceTemplate` system stays untouched. |
| First reference implementation? | A `ContentTypeList` plugin in `mcp_server_examples` (no additional built-ins). |
| Admin UI parity? | Full parity — a dedicated settings form in `mcp_server_ui` mirroring `ResourcePluginSettingsForm`. |
| Target branch? | `2.x` (current working branch); module is pre-release per `AGENTS.md`. |
| Plugin contract shape? | Mirror `ResourceTemplate`: one plugin can enumerate many concrete resources (`getResources()` returns an array). |
| Content return shape? | Structured — text OR blob plus `mimeType`, aligned with `Mcp\Schema\Content\ResourceContents`. Supports non-JSON resources. |
| Subscriptions / listChanged? | Out of scope. Follow-up captured in `.ai/task-manager/scratch/resource-provider-notifications-followup.md`. |
| Access control model? | Per-plugin `checkAccess(string $uri, AccountInterface $account)` mirroring `ResourceTemplateInterface`. |

## Executive Summary

The MCP specification and the `mcp/sdk` Builder distinguish two related concepts: **resource templates** (parameterized URIs such as `drupal://entity/{entity_type}/{entity_id}`) and **concrete resources** (fully-qualified URIs discoverable via `resources/list`, e.g. `drupal://content-types`). The `mcp_server` module currently only supports the first kind — `McpServerFactory::registerResources()` iterates configured `ResourceTemplate` plugins and calls `$builder->addResourceTemplate()`. There is no corresponding wiring for `$builder->addResource()`, so Drupal cannot surface any discoverable concrete resources to MCP clients today.

This plan adds a parallel plugin type — called a **Resource Provider** to avoid collision with the SDK's `Mcp\Capability\Attribute\McpResource` and with Drupal's existing `ResourceTemplate` naming — that lets module authors enumerate one or more concrete MCP resources and supply their content. The new type shares the design vocabulary of the existing `ResourceTemplate` system (attribute + interface + base + manager + config-object + admin form) so contributors already familiar with resource templates feel at home, but its registration path calls `$builder->addResource()` instead of `addResourceTemplate()`. A first reference implementation lives in `mcp_server_examples` and exposes a single resource URI listing the site's node content types, directly answering the issue's motivating example.

The outcome is that MCP clients calling `resources/list` see Drupal-provided concrete resources (starting with the content type list), can read them via `resources/read`, and — in combination with the pre-existing `ContentEntityResourceTemplate` — can then fetch specific entities of the bundles they just discovered. The delta is additive: no existing APIs or config shapes change.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
|---|---|---|
| Only `ResourceTemplate` plugins exist (parameterized URIs). | Both `ResourceTemplate` and a new `ResourceProvider` plugin type exist, side by side. | MCP spec has two distinct concepts; clients use `resources/list` (concrete) and `resources/templates/list` (templates) separately. Without concrete resources, clients cannot discover any Drupal data without guessing template parameters. |
| `McpServerFactory` wires only `addResourceTemplate()`. | `McpServerFactory` also wires `addResource()` for enabled provider plugins. | The SDK already supports concrete resources — we're not using that entry point. |
| No built-in way to advertise "what's available on this site" (e.g. which bundles exist). | `ContentTypeListResource` in `mcp_server_examples` exposes `drupal://content-types` returning the site's node bundles. | Directly answers the issue's example use case and gives clients a discovery path into the existing `ContentEntityResourceTemplate`. |
| Admin UI has one settings page at `/admin/config/services/mcp-server/resources` (templates only). | That page remains for templates; a new sibling at `/admin/config/services/mcp-server/resource-providers` handles providers with the same enable/per-plugin-config UX. | Keeps admin surface discoverable and matches the plugin-type split. Mirroring the existing form keeps maintenance cost low. |
| `mcp_server.resource_plugins` config object stores template plugin enablement. | A new `mcp_server.resource_providers` config object stores provider plugin enablement, with a `configuration.*` schema branch keyed by plugin id. | Keeps the two plugin types independent so enabling/disabling a provider never races with template config migrations. |

### Background

- `mcp/sdk ^0.4.0` (see plan 35, already archived) exposes both `Builder::addResource()` and `Builder::addResourceTemplate()`. The concrete-resource handler receives no URI argument — each registered resource has its own handler closure bound to its URI.
- Drupal's existing `ResourceTemplateInterface` already models `getResources(): array` as "enumerate the concrete URIs this plugin offers" — but those URIs are subsequently registered as *templates* with `addResourceTemplate()`. That's a semantic mismatch the new plugin type will correct: enumeration → `addResource()`, not `addResourceTemplate()`.
- The module has no Drupal module dependencies at the core level and the `mcp_server_ui` submodule owns all admin forms (per `AGENTS.md`). The plan respects that split.
- Per `AGENTS.md`, **no backwards compatibility** shims are required; the module is pre-release.
- Subscriptions and `listChanged` are intentionally out of scope — see `.ai/task-manager/scratch/resource-provider-notifications-followup.md`.

## Architectural Approach

```mermaid
flowchart LR
  subgraph core [mcp_server core]
    A[#ResourceProvider attribute]
    B[ResourceProviderInterface]
    C[ResourceProviderBase]
    D[ResourceProviderManager]
    E[McpServerFactory::registerResourceProviders]
    F[(config: mcp_server.resource_providers)]
    G[config/schema entry]
  end
  subgraph ui [mcp_server_ui]
    H[ResourceProviderSettingsForm]
    I[Routing: /admin/.../resource-providers]
  end
  subgraph ex [mcp_server_examples]
    J[ContentTypeListResource plugin]
    K[config/install: default enablement]
  end
  subgraph sdk [mcp/sdk Builder]
    L[addResource]
  end

  A -->|discovers| D
  D -->|creates| C
  B -->|contract| C
  E -->|reads| F
  E -->|uses| D
  E -->|calls| L
  H -->|writes| F
  I --> H
  J -->|implements| B
  K -->|seeds| F
  G -->|validates| F
```

### Component 1 — Plugin contract in `mcp_server` core

**Objective**: Define the minimum surface a Resource Provider plugin must implement, so providers can enumerate one or more concrete URIs, return content for any of them, and express per-URI access control — all without knowing anything about the SDK.

The contract lives under `src/` alongside the existing `ResourceTemplateInterface`:

- `src/Attribute/ResourceProvider.php` — an `AttributeBase` subclass with `id`, `label`, `description`, `module_dependencies`. Targets `TARGET_CLASS` only.
- `src/Plugin/ResourceProviderInterface.php` — methods:
  - `getResources(): array` — each entry: `uri` (required string), `name` (required string), `description` (optional string), `mimeType` (optional string), `size` (optional int).
  - `getResourceContent(string $uri): ?ResourceContents` (or a small module-owned value object with `uri`, `mimeType`, `text`, `blob`) — returns content for one of the URIs this plugin enumerated, or `NULL` for not-found. Mirroring the SDK's `Mcp\Schema\Content\ResourceContents` shape keeps registration wiring trivial.
  - `checkAccess(string $uri, AccountInterface $account): AccessResultInterface` — per-URI access gate; default in the base class returns `AccessResult::forbidden()` so plugins must opt in.
  - `getConfiguration()` / `setConfiguration()` / `isEnabled()` — same pattern as `ResourceTemplateInterface`.
  - `buildConfigurationForm(...)` / `validateConfigurationForm(...)` / `submitConfigurationForm(...)` — optional per-plugin config UI hooks, same pattern as `ResourceTemplateBase`.
  - `getDependencies(): array` — module machine names the plugin requires (from the attribute).
- `src/Plugin/ResourceProviderBase.php` — abstract class analogous to `ResourceTemplateBase`: holds configuration merge, default enabled-flag, empty form hooks, reasonable defaults for `getResourceType()`/`getTitle()`/`getDescription()` read from the plugin definition.
- `src/Plugin/ResourceProviderManager.php` — `DefaultPluginManager` subclass using `AttributeClassDiscovery` on `Plugin/ResourceProvider` subdirectories of every enabled module. Alter hook: `mcp_server_resource_provider`.

Design choice: the method is `getResources()` (plural) even for single-URI plugins. This mirrors the existing `ResourceTemplateInterface` vocabulary and keeps the door open for plugins that need to enumerate multiple URIs (e.g. one per vocabulary). The SDK registers each returned entry as a separate concrete resource.

### Component 2 — Registration path in `McpServerFactory`

**Objective**: Hook the new plugin type into server build so its resources show up in `resources/list` and are readable via `resources/read`.

Add `registerResourceProviders(Builder $builder)` next to the existing `registerResources()` private method. It mirrors the shape of the existing method but:

- Reads the new `mcp_server.resource_providers` config object (key: `plugins`).
- For each enabled entry, instantiates the plugin via `ResourceProviderManager::createInstance()`.
- For each entry the plugin returns from `getResources()`, calls `$builder->addResource()` with:
  - `handler`: a closure that invokes `$plugin->getResourceContent($uri)` and maps the returned value object into the SDK's `ResourceContents` wire shape (text vs blob + mimeType). If the plugin returns `NULL`, the handler throws an appropriate SDK exception so the client sees a proper JSON-RPC error.
  - `uri`, `name`, `description`, `mimeType`, `size` from the plugin's `getResources()` entry.
- The registration loop is identical in structure to `registerPluginResources()`; we deliberately do not consolidate the two to keep diff locality and make the different SDK entry points explicit.

Call the new method from `build()` right after `registerResources()`.

Access control: the same event that already guards template reads (`McpAuthorizeCallEvent` emitted by the auth layer, per `references/auth/index.md`) is emitted for provider reads as well. The plan adds an operation descriptor type for concrete resources so `mcp_server_oauth` and other subscribers can differentiate if they need to. The plugin's `checkAccess()` is invoked inside the read handler before content is returned (symmetric with template plugin behavior).

### Component 3 — Config object and schema

**Objective**: Persist which provider plugins are enabled and their per-plugin configuration, with typed config schema.

- New config object: `mcp_server.resource_providers` with the same structural pattern as `mcp_server.resource_plugins` — a `plugins` sequence of mappings with `id`, `enabled`, `configuration`.
- Schema entry in `config/schema/mcp_server.schema.yml`:
  - `mcp_server.resource_providers` (type: `config_object`).
  - `mcp_server.resource_provider.*` (fallback mapping with `enabled: boolean`), mirroring the existing `mcp_server.resource_template.*` fallback.
- No `config/install` entry in core — core ships zero plugins, so the config starts empty. Example installation comes from `mcp_server_examples` (Component 5).

### Component 4 — Admin UI in `mcp_server_ui`

**Objective**: Give site builders an enable/disable + per-plugin configuration screen that matches the templates screen.

- New form: `modules/mcp_server_ui/src/Form/ResourceProviderSettingsForm.php`, structurally mirroring `ResourcePluginSettingsForm`. Reuses `PluginSelectionFormTrait` if it's already in the directory (it is).
- Route: `/admin/config/services/mcp-server/resource-providers` added to `modules/mcp_server_ui/mcp_server_ui.routing.yml`.
- Local task (tab) added on the MCP server admin page so providers sit alongside templates in the same tab group. This avoids creating a separate top-level admin item.
- Dependency check: the form hides plugins whose `module_dependencies` are not all installed, matching the behavior of the templates form.

### Component 5 — Reference implementation in `mcp_server_examples`

**Objective**: Ship one plugin that directly answers the issue's motivating example and proves the contract works end to end.

- `modules/mcp_server_examples/src/Plugin/ResourceProvider/ContentTypeListResource.php`:
  - Attribute: `id: 'content_type_list'`, label "Content Type List", description, `module_dependencies: ['node']`.
  - `getResources()` returns a single entry with `uri: 'drupal://content-types'`, `mimeType: 'application/json'`.
  - `getResourceContent()` loads `NodeType::loadMultiple()`, returns a JSON-encoded list of `{id, label, description}` per bundle, respecting which bundles the account can see (`access view`). Returned via the text field of the value object with `mimeType: 'application/json'`.
  - `checkAccess()` returns `AccessResult::allowedIfHasPermission($account, 'access content')` (cacheable), with `UserCacheContext` and the `node_type_list` cache tag.
- Default config: extend `modules/mcp_server_examples/config/install/` with `mcp_server.resource_providers.yml` enabling the `content_type_list` plugin out of the box, matching how `content_entity` is seeded for templates.
- Add a schema branch to `modules/mcp_server_examples/config/schema/mcp_server_examples.schema.yml` for `mcp_server.resource_provider.content_type_list` (no plugin-specific keys beyond the base `enabled`).
- Update `modules/mcp_server_examples/README.md` to mention the new example.

### Component 6 — Documentation

**Objective**: Keep the module's reference docs authoritative so `AGENTS.md` pointers still work.

- `references/resources/index.md` — add a second bullet for `resource-providers.md`.
- New `references/resources/resource-providers.md` — mirrors the style of `resource-plugins.md`: interface shape, registration path, config object name and admin form location, list of built-ins (noting the example ships in `mcp_server_examples`).
- `AGENTS.md` — extend the "When working with resources" paragraph to name both plugin types and both config objects. No new top-level section.

### Component 7 — Tests

**Objective**: Prove module-specific behavior (per the module's testing philosophy in `AGENTS.md`): enumeration, registration, access gating. Do not duplicate framework or SDK tests.

- **Kernel test** (`tests/src/Kernel/Plugin/ResourceProviderRegistrationTest.php`): builds the server with a test provider plugin enabled and asserts the concrete resource shows up in the SDK's resource registry with the expected URI, name, and mimeType; asserts that `getResourceContent()` output surfaces via the read handler; asserts that `checkAccess()` returning forbidden yields a JSON-RPC forbidden error rather than leaking content. Uses a throwaway test-only provider plugin under `tests/modules/mcp_server_test/`.
- **Functional test (helper methods only, per AGENTS.md)**: extend the one allowed `mcp_server_ui` functional test (or add the single allowed `mcp_server_ui` functional if none exists) with helper methods exercising the new admin form: enable/disable and save of per-plugin config. No new functional-JS test.
- **Examples module**: a kernel test in `modules/mcp_server_examples/tests/` that asserts `ContentTypeListResource::getResources()` enumerates exactly one URI and that `getResourceContent('drupal://content-types')` returns JSON containing every defined node type for an authenticated user, and an empty list (or access denied per the access check) for an anonymous user without `access content`.

No tests for base-class plumbing (that's framework behavior) or for SDK handler dispatch (that's SDK behavior).

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>
- **Naming collision with SDK `McpResource` attribute and with Drupal's existing `ResourceTemplate` plugin.**
    - **Mitigation**: Name the new plugin type `ResourceProvider` (attribute, interface, base, manager) so there is no ambiguity with either the SDK's `Mcp\Capability\Attribute\McpResource` or the in-module `ResourceTemplate`. Docs and admin labels use the phrase "Resource Provider" throughout.
- **Handler closure capture of stateful plugin instances**: a single plugin instance could be called for many URIs in the same request, and consecutive requests could reuse it with different configurations.
    - **Mitigation**: Instantiate one plugin per config entry at server-build time (once per HTTP request), and have the closure call back into that instance. This is the same pattern `registerPluginResources()` already uses for templates.
- **Content size for large enumerations (e.g. site with hundreds of bundles)**: `getResources()` executed at `resources/list` time may get heavy.
    - **Mitigation**: The SDK already paginates `resources/list`. Plugins should keep `getResources()` cheap (no content generation there — just metadata). Call out the cost model in `references/resources/resource-providers.md`.
</details>

<details>
<summary>Implementation Risks</summary>
- **Two very similar admin forms in `mcp_server_ui` tempt a shared base class**.
    - **Mitigation**: Accept the duplication for now. Per the `PRE_PLAN` simplicity rule, extracting an abstract base is YAGNI until a third consumer appears. Both forms already share `PluginSelectionFormTrait`.
- **Example plugin could short-circuit access if `access content` is too coarse**.
    - **Mitigation**: Document the permission used and the filtering inside `getResourceContent()` (only bundles the account can view). Expose no caches without cache-context metadata.
</details>

<details>
<summary>Integration Risks</summary>
- **`mcp_server_oauth` may need awareness of the new operation to scope per-resource access**.
    - **Mitigation**: Emit the same `McpAuthorizeCallEvent` shape already used for templates, tagged with a new operation type enum value for concrete resources so subscribers can discriminate without breaking existing ones. Check the event is wired in a kernel test, not a unit test, since the auth pipeline is module-specific glue.
- **Existing sites upgrading from an earlier 2.x build**: a new config object does not exist yet in prior installs.
    - **Mitigation**: Module is explicitly pre-release (`AGENTS.md`). No upgrade path needed; sites re-import config.
</details>

## Success Criteria

### Primary Success Criteria

1. An MCP client connected to `/_mcp` sees at least one entry in `resources/list` when `mcp_server_examples` is enabled, and that entry points at `drupal://content-types`.
2. Calling `resources/read` with `uri: drupal://content-types` returns a JSON body listing every node content type visible to the authenticated user, with `mimeType: application/json`.
3. The admin page at `/admin/config/services/mcp-server/resource-providers` lists discovered provider plugins, lets a site builder enable/disable them, and persists `mcp_server.resource_providers` config.
4. Disabling the `content_type_list` provider on the admin page removes the URI from a subsequent `resources/list` response (after cache rebuild).
5. `phpunit`, `phpcs --standard=Drupal,DrupalPractice`, and `phpstan` all pass.

## Self Validation

Concrete steps an LLM executes after task completion to verify the real system:

1. Run `vendor/bin/drush en mcp_server_examples mcp_server_ui -y` from `/var/www/html` and rebuild cache.
2. Execute `vendor/bin/drush eval 'print_r(\Drupal::config("mcp_server.resource_providers")->get("plugins"));'` and confirm the `content_type_list` entry is present and `enabled: true`.
3. Open `/admin/config/services/mcp-server/resource-providers` with Playwright CLI (`npx playwright` from `/var/www/html`), take a screenshot, and confirm the "Content Type List" row is present and checked.
4. Send a `resources/list` JSON-RPC call to `/_mcp` with an initialized session using `curl` (scripted — same pattern as the archived plan 35 verification transcripts). Confirm the response contains a resource with `uri: drupal://content-types`. Save the transcript under `.ai/task-manager/plans/36--resource-plugin-type/verification/resources-list.json`.
5. Send a `resources/read` JSON-RPC call with the same URI via the same transport. Confirm the returned `contents[0].text` parses as JSON and lists at least the default `article` and `page` bundles on a standard profile, and that `mimeType` is `application/json`. Save the transcript under `.../verification/resources-read.json`.
6. Disable the plugin via the admin form, rebuild cache, re-run step 4, confirm the URI is gone. Capture before/after transcripts.
7. Repeat step 5 as an anonymous user (no session auth) and confirm either forbidden response or an empty bundle list depending on `access content` permissions on the anonymous role — whichever is configured on the site.
8. Run `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/ web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/` from `/var/www/html` and confirm all new tests pass.
9. Run `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` and `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` from `/var/www/html` and confirm both exit clean.

## Documentation

- **New**: `references/resources/resource-providers.md` (style-matched to `resource-plugins.md`).
- **Update**: `references/resources/index.md` — add the new bullet.
- **Update**: `AGENTS.md` — extend the "When working with resources" paragraph to name both plugin types and both config objects (`mcp_server.resource_plugins`, `mcp_server.resource_providers`).
- **Update**: `modules/mcp_server_examples/README.md` — list the `content_type_list` example.
- **No change**: core `mcp_server.info.yml`, top-level `README.md` (unchanged feature list — this is an internal extension point, not a user-visible capability worth top-line billing yet).

This plan **does** update assistant-facing documentation (`AGENTS.md`) and reference docs under `references/`.

## Resource Requirements

### Development Skills

- Drupal 11 module/plugin architecture, `DefaultPluginManager` with attribute discovery, config object + schema authoring, admin form + routing in a sub-module.
- Familiarity with `mcp/sdk ^0.4.0` Builder API (`addResource` vs `addResourceTemplate`) and the session auth pipeline under `references/auth/index.md`.
- PHP 8.3 typed-property patterns used throughout this codebase (see `AGENTS.md` style guide).

### Technical Infrastructure

- Composer-installed `mcp/sdk ^0.4.0` (already present; plan 35 archived).
- `drush`, `phpunit`, `phpcs`, `phpstan` as invoked by existing module scripts.
- Playwright (via the site's existing tooling) for the admin form screenshot step.
- An MCP-capable JSON-RPC client (or hand-crafted `curl` script, same pattern as plan 35's verification transcripts) for the `/_mcp` validation calls.

## Integration Strategy

- **With existing `ResourceTemplate`**: purely additive; no code in the template path changes.
- **With `mcp_server_oauth`**: new operation descriptor value; existing scope-mapping config continues to work and can optionally be extended to scope the new operation.
- **With `mcp_server_ui`**: new sibling form, same routing convention and tab group as existing forms.
- **With `mcp_server_examples`**: new example plugin + install config, declared alongside the existing `ContentEntityResourceTemplate`.

## Notes

- Subscriptions and `notifications/resources/list_changed` are explicitly out of scope; follow-up doc at `.ai/task-manager/scratch/resource-provider-notifications-followup.md`.
- No BC layer, per `AGENTS.md` (module is pre-release).
- The plugin-type name **Resource Provider** was chosen over "Resource" to avoid collision with the SDK's `McpResource` attribute and to make the role ("provides resources") obvious to contributors.

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### Dependency Diagram

```mermaid
graph TD
    001[Task 001: Core Plugin Contract]
    002[Task 002: Config Schema]
    003[Task 003: Factory Registration]
    004[Task 004: Admin UI Form]
    005[Task 005: Example ContentTypeListResource]
    006[Task 006: Tests]
    007[Task 007: Documentation]

    001 --> 003
    002 --> 003
    001 --> 004
    002 --> 004
    001 --> 005
    002 --> 005
    003 --> 005
    003 --> 006
    004 --> 006
    005 --> 006
    001 --> 007
    003 --> 007
```

### ✅ Phase 1: Foundations (Core Contract + Schema)
**Parallel Tasks:**
- ✔️ Task 001: Core Plugin Contract (attribute, interface, base, manager, service)
- ✔️ Task 002: Config schema for `mcp_server.resource_providers`

### ✅ Phase 2: Wiring, Admin UI, and Documentation
**Parallel Tasks:**
- ✔️ Task 003: Register providers in `McpServerFactory` (depends on: 001, 002)
- ✔️ Task 004: Admin UI form + route + local task (depends on: 001, 002)

### ✅ Phase 3: Reference Implementation + Documentation
**Parallel Tasks:**
- ✔️ Task 005: `ContentTypeListResource` example (depends on: 001, 002, 003)
- ✔️ Task 007: References docs + AGENTS.md update (depends on: 001, 003)

### ✅ Phase 4: Tests
**Parallel Tasks:**
- ✔️ Task 006: Kernel + functional-helper test coverage (depends on: 003, 004, 005)

### Post-phase Actions
Per phase: run `vendor/bin/phpcs --standard=Drupal,DrupalPractice` and `vendor/bin/phpstan analyse` on the files touched in that phase. After Phase 4, run the full test command from `AGENTS.md`.

### Execution Summary
- Total Phases: 4
- Total Tasks: 7

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-19

### Results

Plan 36 delivered a complete `ResourceProvider` plugin type that lets Drupal modules register concrete MCP resources (fully-qualified URIs) via the SDK's `Builder::addResource()` entry point. All seven tasks finished clean across four phases:

- **Phase 1 (Foundations)**: `#[ResourceProvider]` attribute, `ResourceProviderInterface`, `ResourceProviderBase`, `ResourceProviderManager`, and the `plugin.manager.mcp_server.resource_provider` service; config schema for `mcp_server.resource_providers:plugins` with a wildcard fallback mapping.
- **Phase 2 (Wiring + Admin)**: `McpServerFactory` iterates enabled providers, invokes `Builder::addResource()` with an access-gated closure that throws `McpAuthorizationDeniedException` on denial and `\RuntimeException('Resource not found')` when content is absent; admin form at `/admin/config/services/mcp-server/resource-providers` lists discoverable providers, toggles enablement, and persists to config.
- **Phase 3 (Reference + Docs)**: `ContentTypeListResource` in `mcp_server_examples` exposes the node-type list as `drupal://content-types` (JSON); `references/resources/index.md` documents the new plugin type; `AGENTS.md` points to it.
- **Phase 4 (Tests)**: Kernel test `ResourceProviderRegistrationTest` reflects into the built `Mcp\Server` to verify discovery, access gating (allowed/forbidden), and missing-content branches via the registered handler closure. `ContentTypeListResourceTest` exercises `getResources()` metadata, JSON content ordering, unknown-URI NULL return, and access gating. The existing `McpServerUiTest` grew a `helperTestResourceProviderSettingsForm()` that submits the new form and asserts round-tripped config.

Full suite: 22 tests, 344 assertions, 0 failures. `phpcs` and `phpstan` clean on all new/modified files.

### Noteworthy Events

- **SDK name pattern collision**: The first run of `McpServerFunctionalTest::testEndToEndWorkflows` hit HTTP 500 after `mcp_server_examples` auto-enabled `content_type_list`. Root cause: `ContentTypeListResource::getResources()` advertised `'name' => 'Content Type List'` (spaces), but `vendor/mcp/sdk/src/Schema/Resource.php` enforces `/^[a-zA-Z0-9_-]+$/`. The SDK's `InvalidArgumentException` was wrapped by `ArrayLoader::load()` as `ConfigurationException`, surfacing as a generic "controller not callable" 500. Fixed by renaming to `content_type_list` and updating the kernel-test assertion. Worth noting for future providers: the plugin ID is a safe default for the advertised name.
- **Reflection into the SDK registry**: The kernel registration test needed to inspect registered resources. The SDK exposes no public accessor, so the test walks `Server → protocol → requestHandlers[] → ReadResourceHandler → referenceProvider` via `\ReflectionProperty::getValue()`. Documented inline in the test so future SDK bumps surface the dependency.
- **Pre-existing `mcp_server_examples` install**: After the docs phase, a local `drush eval` returned NULL for `mcp_server.resource_providers:plugins`. This turned out to be an environment artifact — install-config is idempotent and only writes on first install. The functional helper (fresh install on every test run) confirms the install config is correct.

### Necessary follow-ups

- **Notifications**: `notifications/resources/list_changed` remains out of scope. The scratch note at `.ai/task-manager/scratch/resource-provider-notifications-followup.md` captures the design options.
- **Subscription endpoints** (`resources/subscribe` / `unsubscribe`) are not implemented; revisit when a concrete use case surfaces.
- No code defects carried forward; all linter/analyser/test gates are green.
