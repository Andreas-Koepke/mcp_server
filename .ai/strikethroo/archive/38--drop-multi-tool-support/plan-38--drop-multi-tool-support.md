---
id: 38
summary: "Enforce one-plugin-equals-one-MCP-tool by removing getTools()/getRegistrations()/checkToolAccess(), promoting tool metadata onto the #[Tool] attribute, dropping ToolRegistration and the composite name helpers, and collapsing the bridge entity onto its plugin/derivative ID."
created: 2026-04-26
---

# Plan: Drop Multi-Tool Tool Plugin Support

## Original Work Order

> to fix https://git.drupalcode.org/project/mcp_server/-/work_items/3585863, bear in mind that we will also want to get https://git.drupalcode.org/project/mcp_server/-/work_items/3585862 down the line (there is some work already underway in 3585862--drop-custom-tool-call)

## Plan Clarifications

| Question | Answer |
| --- | --- |
| Where should tool metadata (inputSchema + readOnly/destructive/idempotent/openWorld) live once `getTools()` is removed? | Extend the `#[Tool]` attribute to carry `inputSchema` and the four annotation flags. |
| What should the MCP tool name be after the change? Can `ToolRegistration` be dropped? | Plugin ID directly (so derivatives are naturally `base_id:derivative_id`). Yes — drop `ToolRegistration` entirely. |
| For the bridge `McpToolConfig` entity: keep its separate `mcp_tool_name` field, or collapse to the entity ID? | Collapse — entity ID is the MCP name. The `mcp_tool_name` field goes away. |
| How should this plan coordinate with the in-progress `3585862--drop-custom-tool-call` branch? | Land 3585863 first on its own branch. `CustomCallToolHandler` stays but is simplified to single-tool semantics; 3585862 then rebases and removes it. |
| AGENTS.md says this module is pre-release with no BC. Confirm no compatibility shims or migrations? | Confirmed — clean cut, no BC, no entity update hooks. |

## Executive Summary

The current `ToolPluginInterface` lets one plugin expose N MCP tools through `getTools(): array` and `getRegistrations(): iterable`. Nothing in the codebase actually uses N: every shipped plugin returns a single-element array, and the bridge derives one plugin per `McpToolConfig` entity. The multi-tool shape forces an awkward contract — composite `plugin_id.tool_id` MCP names (the `:` was already changed to `.` in plan 37), per-tool access checks, composite-ID parsing helpers, a `ToolRegistration` DTO, and a custom request handler that re-resolves registrations by name. None of that complexity earns its keep.

This plan enforces one plugin == one MCP tool. Tool metadata (input schema, annotations) moves onto the `#[Tool]` attribute so a plugin's identity, schema, and flags live in one place. `ToolPluginInterface` collapses to a small contract: title/description/dependencies, `execute()` (single tool), `checkAccess()`, plus the existing configuration/enable plumbing. `ToolRegistration`, `getAllTools()`, `getTool()`, `parseToolId()`, and `checkToolAccess()` all disappear. The bridge `ToolApi` plugin keeps its deriver pattern, and the derivative plugin ID *is* the MCP tool name. This requires that derivative plugin IDs be valid MCP names (no `:`); plan 37 owns that alignment by replacing Drupal's hardcoded `:` derivative separator with `.` at the discovery layer for all `mcp_server` plugin managers. Plan 38 lands on top of plan 37 and assumes that work is in place — `tool_api.<entity_id>` is the canonical Drupal plugin ID *and* the MCP tool name, with no boundary translation in this plan. The `McpToolConfig` entity loses its `mcp_tool_name` field; the entity ID is the derivative ID and therefore the MCP-name suffix.

`CustomCallToolHandler` survives in this plan, but only just — it now looks up by plugin ID, calls `execute()` directly, and no longer juggles `ToolRegistration`. That makes it the lightest possible bridge for the follow-up issue (3585862) which will replace it with the SDK's `RunTimeHandlerInterface`. Choosing this ordering keeps each MR focused: 3585863 simplifies the contract, 3585862 swaps the dispatch mechanism on top of an already-clean foundation.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
| --- | --- | --- |
| `ToolPluginInterface` declares `getTools()`, `getRegistrations()`, `executeTool(?ToolRegistration, string $toolId, array, ?ClientGateway)`, `checkToolAccess(string $toolId, ...)`. | Interface declares `execute(array $arguments, ?ClientGateway $gateway): array` and `checkAccess(AccountInterface)` only — no per-tool variants, no registration parameter. | Each plugin is exactly one tool, so the per-tool overloads have nothing meaningful to dispatch on. |
| `#[Tool]` attribute carries `id`, `label`, `description`, `module_dependencies`, `deriver`. | Attribute additionally carries `input_schema` (array) and `annotations` (`readOnly`, `destructive`, `idempotent`, `openWorld`) — either as discrete fields or as a single `annotations` array. | Metadata that defines a tool should be co-located with the `#[Tool]` declaration. Plugins (including derivative-aware ones like `ToolApi`) can still override via the plugin definition since derivers populate the same keys. |
| `ToolRegistration` DTO carries `mcpName`, `description`, `inputSchema`, `pluginId`, `configEntity`. | Class deleted. The plugin instance plus its plugin definition is the single source of truth. | One plugin per tool means MCP name == plugin ID, and the plugin definition already carries description/schema/annotations. |
| `ToolPluginManager::getAllTools()`, `::getTool(string)`, `::parseToolId(string)`, `::getRegistrations(): iterable`. | Manager exposes only `getDefinitions()` (inherited) plus a small helper to instantiate enabled plugins. No composite-ID API surface. | Composite IDs and lookup helpers were artifacts of multi-tool dispatch; the simpler shape removes them. |
| `ToolPluginBase::getRegistrations()` builds composite `plugin_id.tool_id` names; `checkToolAccess()` proxies to `checkAccess()`. | Both methods removed. `getRegistrations()` no longer exists; access checks are plugin-level only. | The default implementations had to fabricate the composite-name machinery — there is nothing to fabricate now. |
| `McpToolConfig` entity stores `id`, `mcp_tool_name`, `tool_id`, `description`, third-party settings. | Entity stores `id`, `tool_id`, `description`, third-party settings. The entity ID is the MCP tool name (and the derivative ID). | The user-editable label was redundant with the machine-name entity ID; collapsing them removes one field, one form element, one config schema entry. |
| `McpToolConfigDeriver` emits derivative definitions keyed by entity ID, with `mcp_tool_name`, `tool_id`, `description` overrides. | Deriver emits derivatives keyed by entity ID with `tool_id`, `description`, and the new attribute keys (`input_schema`, annotations) computed from the underlying `drupal/tool` definition. | The MCP tool name is the derivative ID itself; the deriver's job is to pre-resolve metadata so plugin instances do not re-walk Tool API at registration time. |
| `ToolApi::getTools()` and `ToolApi::getRegistrations()` re-resolve the bound Tool API definition on every call; `executeTool()` dispatches by `tool_id`. | `ToolApi::execute(array, ?ClientGateway)` resolves the Tool API plugin once from the plugin definition and runs it. | Single-tool semantics let the plugin assume "I am one tool" — the Tool API tool ID lives in the plugin definition produced by the deriver. |
| `CustomCallToolHandler` finds a `ToolRegistration` by MCP name, dispatches `executeTool()`, and routes through a custom dispatch path. | Handler looks up the tool plugin by ID (== MCP name), checks access, dispatches `execute()`. No `ToolRegistration`, no per-tool `toolId` argument. | Required intermediate state for 3585862, which will replace the handler with the SDK's `RunTimeHandlerInterface`. Keep the surface minimal so the follow-up swap is a delete-and-replace. |
| `McpAuthorizeCallEvent` / `McpOperationDescriptor` carry `configEntity` derived from `ToolRegistration`. | They keep working: the descriptor is still built in `CustomCallToolHandler`, but the config entity is resolved through a plugin-level hook (`getConfigEntity(): ?ConfigEntityInterface` on a small new interface implemented by `ToolApi`, default `NULL`). | The `mcp_server_oauth` subscriber depends on `configEntity` to read third-party settings; this plan must not regress OAuth scope enforcement. (3585862 will move authorization into plugin `access()` and may delete the event entirely, but that is out of scope here.) |
| `ToolAutocompleteController` calls `getAllTools()`. | Controller iterates `getDefinitions()` directly and reads `id`, label, description from each definition. | `getAllTools()` is gone; plugin definitions already expose everything the autocomplete needs. |
| `references/tools/index.md`, `plugin-contract.md`, `tool-registration.md`, `tool-api-bridge.md`, `tool-configuration.md` describe multi-tool plugins and `ToolRegistration`. | References describe the one-plugin-one-tool contract, the extended `#[Tool]` attribute, and the simpler bridge entity. `tool-registration.md` either disappears or is rewritten as a short note that registration is one-to-one. | Documentation is the contract for contributors; stale docs would re-introduce the multi-tool pattern. |
| Existing tests reference `ToolRegistration`, `executeTool()` signatures, and composite tool names. | Tests are updated to the new contract; assertions use plain plugin IDs as MCP names. | Tests must follow the contract change; framework-only tests stay out of scope per AGENTS.md testing philosophy. |

### Background

- The `2.x` branch is in active development with no release. AGENTS.md is explicit: no BC layers, no migrations.
- Plan 37 lands the discovery-layer separator change (`:` → `.`) for every `mcp_server` plugin manager via a `DotDerivativeDiscoveryDecorator` + trait. After plan 37, derivative plugin IDs are valid MCP names. The old `ToolPluginBase::getRegistrations()` composite-name machinery still produces names like `echo:echo` until this plan deletes that machinery wholesale. Plan 37 deliberately does not patch the composite-name path because plan 38 deletes it.
- The `mcp_server_oauth` submodule reads `mcp_server_oauth.authentication_mode` and `mcp_server_oauth.scopes` from the operation's config entity third-party settings. Today that entity flows through `ToolRegistration::configEntity`. This plan needs to preserve the data flow even after `ToolRegistration` is deleted; the cleanest path is a small `ConfigEntityAwareToolPluginInterface` (or equivalent name) implemented only by `ToolApi`, with `CustomCallToolHandler` calling `instanceof` and pulling the entity from the plugin.
- The 3585862 WIP (`8f8c63e`) on `3585862--drop-custom-tool-call` already starts swapping `CustomCallToolHandler` for the SDK's `RunTimeHandlerInterface`, but it preserves the multi-tool shape (it adds a `registration` to plugin configuration). After this plan lands, that branch's diff against `2.x` shrinks: no `getRegistrations()` to keep around, no `registration` configuration shim, no need for the WIP "find registration by mcp name == plugin id" helper.
- The bridge's `resolveToolApiId()` accepts both `tool_api:foo` and `foo___bar`-shaped legacy stored IDs. Pre-release means we can also drop the legacy normalisation in this plan — the deriver emits clean IDs and the entity field accepts only the canonical Tool API plugin ID.

## Architectural Approach

The change has four cooperating moves: tighten the plugin contract, promote metadata onto the attribute, simplify the bridge, and reshape the handler. Below is the runtime topology after the plan lands.

```mermaid
flowchart LR
  subgraph Discovery
    A[#Tool attribute<br/>id, label, description,<br/>input_schema, annotations,<br/>module_dependencies, deriver]
    A -->|discovered by| M[ToolPluginManager]
    D[McpToolConfigDeriver] -->|emits derivatives:<br/>plugin_id = tool_api.&lt;entity_id&gt;<br/>(separator from plan 37)| M
    M -->|getDefinitions| F[McpServerFactory]
  end

  subgraph Registration
    F -->|for each enabled plugin id| B[Builder::addTool<br/>name = plugin_id verbatim<br/>schema/desc from definition]
  end

  subgraph Dispatch
    R[CallToolRequest<br/>name = plugin_id] --> H[CustomCallToolHandler]
    H -->|createInstance plugin_id| P[ToolPluginInterface]
    H -->|access| OA[McpAuthorizeCallEvent<br/>+ configEntity from plugin if any]
    OA --> SUB[mcp_server_oauth subscriber]
    H -->|execute arguments, gateway| P
    P --> X[CallToolResult]
  end
```

### Plugin Contract Simplification
**Objective**: Reduce `ToolPluginInterface` to the minimum surface a one-tool plugin needs, so contributors stop writing multi-tool boilerplate.

The interface keeps `getTitle()`, `getDescription()`, `getDependencies()`, `getConfiguration()`, `setConfiguration()`, `isEnabled()`, and `checkAccess()`. It adds a single `execute(array $arguments, ?ClientGateway $gateway): array` method (matching today's `executeTool()` semantics minus the registration/toolId parameters). It drops `getTools()`, `getRegistrations()`, `executeTool()`, and `checkToolAccess()`. `ToolPluginBase` follows the same pruning and provides default implementations only for the access check (`AccessResult::allowed()`), configuration, and enablement.

A small optional interface — `ConfigEntityAwareToolPluginInterface` — declares `getConfigEntity(): ?ConfigEntityInterface`. Only `ToolApi` implements it. This keeps the OAuth integration working without leaking config-entity awareness into the core plugin contract, and gives 3585862 a clean place to fold authorization into the plugin's `access()` method later.

### Metadata on the Attribute
**Objective**: Make `#[Tool]` the single source of truth for everything the SDK needs to register a tool.

The `#[Tool]` attribute gains `input_schema` (array, default `[]`) and either four boolean flags (`destructive`, `read_only`, `idempotent`, `open_world`) or a single `annotations` array. Discrete fields are simpler to reason about and keep the attribute call site readable; the plan uses discrete booleans. Defaults match safe values (`destructive: false`, `read_only: false`, `idempotent: false`, `open_world: false`).

`ToolPluginManager::createInstance()` does not need any extra work — `DefaultPluginManager` already exposes attribute fields through the plugin definition, so `$plugin->pluginDefinition['input_schema']` is read by the registration pipeline directly. Derivatives override these keys via the deriver, exactly as they do for `description` today.

### Bridge Collapse
**Objective**: Make the bridge entity, deriver, and `ToolApi` plugin reflect the one-to-one shape.

`McpToolConfig` keeps `id` (the derivative ID, also the MCP-name suffix after the `tool_api.` prefix), `tool_id` (the underlying Tool API plugin ID), `description`, and existing third-party settings. `mcp_tool_name` is removed from the schema, the form, the list builder, and the entity's accessor. Existing dev-only entities will not be migrated — pre-release semantics.

`McpToolConfigDeriver` emits one derivative per enabled entity keyed by entity ID. Each derivative's plugin definition carries `tool_id`, `description`, `input_schema` (computed from the bound Tool API definition's input definitions), and the four annotation booleans (computed from the Tool API definition's `isDestructive()` etc., with sensible defaults for the rest). Derivatives that reference a missing or invalid Tool API tool log a warning and are skipped — same fail-open behaviour as today. The deriver returns derivatives keyed by entity ID; the discovery layer (re-paved by plan 37) produces the final `tool_api.<entity_id>` plugin ID.

`ToolApi` becomes a slim plugin with `execute(array, ?ClientGateway)` resolving the Tool API tool from `pluginDefinition['tool_id']`, handling argument upcasting/handle-token resolution, and downcasting entity outputs. `getConfigEntity()` (from the new optional interface) loads the `mcp_tool_config` entity by its plugin's derivative ID. `resolveToolApiId()` is dropped; the deriver stores the canonical ID directly.

### Handler and Factory Reshape
**Objective**: Keep dispatch working over the simpler contract and stay out of 3585862's way.

`McpServerFactory::registerTools()` iterates `ToolPluginManager::getDefinitions()`, instantiates each enabled plugin, and calls `Builder::addTool(handler: static fn() => NULL, name: $plugin_id, description: ..., inputSchema: ...)` (still a noop handler — the SDK dispatch is intercepted by `CustomCallToolHandler` until 3585862 replaces it).

`CustomCallToolHandler::handle()` looks up the plugin by ID directly via `ToolPluginManager::createInstance($request->name)`. It builds an `McpOperationDescriptor` whose `configEntity` comes from `$plugin instanceof ConfigEntityAwareToolPluginInterface ? $plugin->getConfigEntity() : NULL`. Authorization via `McpAuthorizeCallEvent` is unchanged (still dispatched to the OAuth subscriber). On allow, it calls `$plugin->execute($arguments, $gateway)`, formats the result, and returns. The `findRegistration()` private helper, the `executeTool()` invocation, and any `ToolRegistration` references are removed.

The OAuth functional and unit tests stay green because the descriptor's `configEntity` is still populated for `tool_api:*` tools — only the source of the entity changes (plugin instead of registration DTO).

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **OAuth third-party-settings flow regresses**: The OAuth subscriber needs `configEntity` to enforce per-tool scope policy. Removing `ToolRegistration` could silently drop the entity reference.
  - **Mitigation**: Introduce `ConfigEntityAwareToolPluginInterface` and have `ToolApi` implement it. `CustomCallToolHandler` derives `configEntity` from the plugin via `instanceof`. The existing `McpServerOAuthTest` functional test catches regressions.
- **Attribute fields silently default to wrong values**: Promoting annotations to `#[Tool]` means contributors who previously set `destructive: TRUE` in `getTools()` could end up with the default `FALSE` if they forget to update the attribute.
  - **Mitigation**: Move all in-tree plugins (`EchoTool`, `ContentLookupTool`) to the new attribute fields in the same change set; the bridge deriver explicitly maps Tool API flags onto the new keys; references document the new fields with a worked example.
- **Plugin definition cache misses**: Adding new attribute fields and reshaping derivative definitions is a discovery-cache change.
  - **Mitigation**: The existing `mcp_server:tools` cache tag plus `mcp_server:discovery` invalidations from `McpToolConfig::postSave()/postDelete()` already cover this; no extra cache wiring needed. Manual `drush cache:rebuild` is part of the validation steps.

</details>

<details>
<summary>Implementation Risks</summary>

- **Scope creep into 3585862 territory**: It is tempting to also remove `CustomCallToolHandler` and the `McpAuthorizeCallEvent` while reshaping the contract.
  - **Mitigation**: Hold the line — the handler is *simplified* but not removed in this plan. The follow-up plan owns the SDK handler swap and the auth-into-`access()` move. This plan must produce a branch that still passes today's OAuth tests unchanged.
- **Bridge entity field removal breaks installed dev sites**: Removing `mcp_tool_name` from the entity schema means existing `mcp_tool_config` entities on dev machines will fail to load.
  - **Mitigation**: AGENTS.md confirms no BC. The implementing tasks include a sanity step ("re-export the example bridge config from `mcp_server_examples`") so the shipped sample stays valid. Dev sites must `drush config:delete mcp_server_tool_bridge.mcp_tool_config.<id>` before deploying. This is acceptable per the project's pre-release stance.
- **Plan 37 has not landed yet**: This plan assumes the derivative separator is `.` everywhere `mcp_server` plugin managers are concerned. If plan 37 slips, the bridge derivative IDs would still encode as `tool_api:<entity_id>`, which the SDK `NameValidator` rejects.
  - **Mitigation**: Sequence is enforced — plan 38 does not start until plan 37 is merged. The first task in this plan's task list verifies the discovery-layer change is in place (e.g., `grep DotDerivativeDiscoveryDecorator src/`). Plan 37 is the dependency boundary; plan 38 trusts it and does not re-implement the separator fix.

</details>

<details>
<summary>Quality Risks</summary>

- **Documentation drifts from code**: The `references/tools/` branch documents the multi-tool contract in detail.
  - **Mitigation**: Documentation updates ship in the same change set as the code. `tool-registration.md` is either rewritten down to a few lines or removed, with `index.md` updated to reflect the simpler topology.
- **Test coverage for the new shape thins out**: Existing tests assert against `ToolRegistration` and composite names; deleting them without replacement could leave the registration pipeline untested.
  - **Mitigation**: Update kernel and functional tests to assert on the new contract using plugin IDs as MCP names. Per AGENTS.md, only one functional/functional-JS test per module — extend existing tests' helper methods rather than adding new test classes.

</details>

## Success Criteria

### Primary Success Criteria

1. `ToolPluginInterface` no longer declares `getTools()`, `getRegistrations()`, `executeTool()`, or `checkToolAccess()`. It declares `execute(array, ?ClientGateway): array` and the existing access/title/description/configuration/enablement methods.
2. The `#[Tool]` attribute carries `input_schema` and the four annotation booleans; `EchoTool`, `ContentLookupTool`, and the bridge deriver populate them; nothing in the codebase still calls `getTools()`.
3. `ToolRegistration`, `ToolPluginManager::getAllTools()`, `::getTool()`, `::parseToolId()`, and `::getRegistrations()` are deleted.
4. The MCP tool name exposed to clients equals the Drupal plugin ID verbatim — for both non-derivative plugins (`echo`, `content_lookup`) and bridge derivatives (`tool_api.search_nodes`). No translation helper exists in the codebase. The dotted form of the bridge derivative comes from plan 37's discovery-layer change, not from any code introduced by this plan.
5. `McpToolConfig` has no `mcp_tool_name` field; the entity ID is the derivative ID (and therefore the MCP-name suffix); the form, list builder, and config schema reflect that.
6. Calling a tool over HTTP at `/_mcp` and over Drush STDIO returns the same successful result as before for both `EchoTool` and a bridge-derived tool.
7. The full test suite passes (`vendor/bin/phpunit` for `mcp_server`, `mcp_server_tool_bridge`, and `mcp_server_oauth`), `phpcs`, and `phpstan` all green.
8. The `mcp_server_oauth` functional test continues to enforce per-tool scope policy without modification beyond the contract rename — proving the OAuth integration was preserved.
9. The 3585862 follow-up branch can rebase cleanly and remove `CustomCallToolHandler`, the `McpAuthorizeCallEvent`/`McpOperationDescriptor` event pair, and the `ConfigEntityAwareToolPluginInterface` shim without re-introducing multi-tool concepts.

## Self Validation

After all tasks are complete, the implementing assistant runs the following concrete checks:

1. Run the full lint and analysis stack and confirm zero warnings:
   - `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/`
   - `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
2. Run all three test buckets and confirm all pass:
   - `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
3. Confirm the symbols are gone — each command must print nothing:
   - `cd /var/www/html/web/modules/contrib/mcp_server && grep -rn "ToolRegistration\b" src modules tests references | grep -v vendor`
   - `cd /var/www/html/web/modules/contrib/mcp_server && grep -rn "getAllTools\|parseToolId\|checkToolAccess\|executeTool" src modules tests references | grep -v vendor`
   - `cd /var/www/html/web/modules/contrib/mcp_server && grep -rn "function getTools\|public function getRegistrations" src modules tests | grep -v vendor`
4. Confirm plan 37's prerequisite is in place: derivative plugin IDs use `.` (e.g. `php -r '$m = \Drupal::service("plugin.manager.mcp_server.tool"); print_r(array_keys($m->getDefinitions()));'` shows no `:` in any tool plugin ID after `mcp_server_examples` is enabled with at least one bridge entity).
5. Boot Drupal and call a tool end-to-end over HTTP using `curl`:
   - Start the dev server, install `mcp_server_examples`, and POST a JSON-RPC `tools/call` for `name: "echo"` (no `:` prefix). Confirm the response wraps `{"echo": "...message..."}` and returns HTTP 200.
   - Repeat with a bridge-derived tool: create one `McpToolConfig` referencing a `mcp_server_test` Tool API tool, call by the dotted MCP name (e.g. `tool_api.my_test`), confirm the result and confirm calling with the colon form (`tool_api:my_test`) returns a tool-not-found error.
6. Inspect the registered tools list to confirm names are plugin IDs:
   - POST a JSON-RPC `tools/list` request to `/_mcp` and verify the returned `tools[].name` values are `echo`, `content_lookup`, and `tool_api.<entity_id>` for any bridge derivatives. No name contains `:`.
7. Exercise the OAuth path:
   - With `mcp_server_oauth` enabled and a `tool_api.*` entity configured with `authentication_mode: required` and a scope, call the tool without a token and assert HTTP 401; call with the configured scope and assert HTTP 200.
8. Run `cd /var/www/html && vendor/bin/drush cache:rebuild` and confirm no PHP notices/warnings appear in the Drupal log (`drush watchdog:show --severity=Warning`).

## Documentation

The plan updates the following documentation in the same change set:

- `references/tools/index.md` — rewrite the runtime-flow numbered list to reflect single-tool dispatch and remove `ToolRegistration` references.
- `references/tools/plugin-contract.md` — replace the interface listing with the new contract; show the extended `#[Tool]` attribute with `input_schema` and the annotation booleans; remove the lookup-helpers section.
- `references/tools/tool-registration.md` — either delete and remove from the index, or shrink to a one-paragraph note that registration is one-to-one and the MCP name equals the plugin ID.
- `references/tools/tool-api-bridge.md` — update to describe the slimmer `ToolApi`, the deriver populating attribute keys, and the entity ID == MCP name == derivative ID equality.
- `references/tools/tool-configuration.md` — remove references to the `mcp_tool_name` field; document that the entity ID *is* the MCP tool name.
- `AGENTS.md` — no changes required: the file does not pin any of the symbols being deleted.
- Module `README.md` (if it lists the multi-tool capability) — update; otherwise no change.

## Resource Requirements

### Development Skills

- Drupal plugin system fluency (`DefaultPluginManager`, attribute discovery, derivatives, `ContainerDerivativeDiscoveryDecorator`).
- Familiarity with `mcp/sdk ^0.4.0`'s `Server::builder()`, `Builder::addTool()`, request/response handlers, and the `NameValidator` rules for tool names.
- Drupal config entity authoring (schema files, form/list builder, third-party settings).
- PHPUnit (Unit, Kernel, Functional) and Drupal testing patterns.

### Technical Infrastructure

- Existing dev environment: PHP 8.3+, the `mcp/sdk ^0.4.0` Composer package, the `drupal/tool` contrib module (for the bridge), and the OAuth submodule's dev dependencies.
- Drush for cache rebuilds and STDIO transport testing.
- `curl` (or any HTTP client) to exercise `/_mcp` end-to-end.

## Integration Strategy

This plan integrates with surrounding work as follows:

- **Plan 37 is a hard prerequisite.** Plan 37 owns the discovery-layer change that makes derivative plugin IDs valid MCP names (the `:` → `.` swap across all `mcp_server` plugin managers). Plan 38 must not start until plan 37 merges; without it, `tool_api:<entity_id>` derivatives would fail SDK name validation.
- This plan lands on its own branch (`3585863--drop-multi-tool-support`) after plan 37 merges to `2.x`.
- The `3585862--drop-custom-tool-call` branch rebases on plan 38's merged result. The WIP commit on that branch becomes much smaller: it deletes `CustomCallToolHandler`, the `McpAuthorizeCallEvent`/`McpOperationDescriptor` event pair, and the `ConfigEntityAwareToolPluginInterface` shim, and wires `ToolPluginInterface` to extend `Mcp\Server\Handler\RunTimeHandlerInterface` so the SDK's `ReferenceHandler` dispatches `execute()`/`filterArguments()` directly.
- No other open branches in the repo currently touch the tool plugin contract, so coordination is limited to plans 37 and 3585862.

## Notes

- The plan deliberately keeps `CustomCallToolHandler` and the `McpAuthorizeCallEvent` event pair alive in this scope. They are technical debt this plan does not pay down — that bill belongs to 3585862. Mixing the two issues into one plan would couple a contract simplification to an upstream-SDK contract change, which is exactly the kind of bundling that makes review and rollback harder.
- The discrete-booleans-vs-`annotations`-array choice for the `#[Tool]` attribute is a micro-decision that can be revisited during implementation if `mcp/sdk` exposes a typed `Annotations` value object — current SDK shape suggests four booleans are simpler.
- The discovery-layer separator change (replacing Drupal's `:` with `.` for all `mcp_server` plugin managers) lives in plan 37, not here. Plan 38 trusts that work and consumes its result; the dotted derivative form is not produced by anything this plan adds.
- Sequencing: plan 37 must merge first. The first task in plan 38's task list verifies the discovery-layer infrastructure is present before any of plan 38's contract changes are touched.

---

**Note**: Manually archived on 2026-04-29
