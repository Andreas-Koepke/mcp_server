---
id: 34
summary: "Wire MCP tool annotations, _meta, and human-readable titles from Drupal tool plugins through ToolRegistration into the SDK so MCP clients see accurate hints, metadata, and labels."
created: 2026-04-19
---

# Plan: Tool Annotations, Meta, and Human-Readable Titles

## Original Work Order

> to address the issues in the module. I will handle the gaps in the SDK separately.

Context: a screenshot of MCP Inspector against this module's `/_mcp` endpoint showed that:
1. The four tool annotation hints (`readOnlyHint`, `destructiveHint`, `idempotentHint`, `openWorldHint`) are not actually being emitted, even though the example plugin already declares them.
2. Per-tool `_meta` is not surfaced.
3. Tools display by their machine name (e.g. `content_lookup:content_lookup`) because no human-readable title is set on the tool.

The investigation confirmed:
- Both the installed `mcp/sdk ^0.1.0` and latest `main` already support `ToolAnnotations`, `Tool._meta`, and the `meta` parameter on `Builder::addTool()`.
- The PHP SDK does **not** yet expose a top-level `Tool.title` (newer spec field), nor does it parse `CallToolRequest.params._meta`. Those gaps are explicitly out of scope per the user; they will be addressed upstream separately.

## Plan Clarifications

| Question | Answer |
|---|---|
| Where should the human-readable title be sourced from? | Derived from the plugin's `label` attribute (and per-derivative label, where derivatives are used). No new per-tool `title` key. |
| Should tools be allowed to declare a static `_meta` array? | Yes. Add a `meta` key to `getTools()` that flows into `ToolRegistration->meta` and `Builder::addTool(meta:)`, and is also readable from the plugin via `$registration->meta`. |
| How should the four annotation hints be required by the interface? | Required, with conservative defaults: `readOnly = false`, `destructive = true`, `idempotent = false`, `openWorld = true`. Defaults apply only when a plugin omits a key. |
| Should the bridge plugin (`ToolApi`) be included? | Yes. Map `ToolDefinition` data and the bridge config entity label into `ToolAnnotations.title`/hints so inspector parity is maintained for both core and bridge-sourced tools. |

## Executive Summary

The MCP server already collects most of the data needed to populate tool annotations, but it silently drops it between the plugin layer (`ToolPluginInterface::getTools()`) and the SDK layer (`Builder::addTool()`). `ToolRegistration` carries only name, description, schema, plugin id, and optional config entity — annotations and `_meta` have nowhere to live, and `McpServerFactory::registerTools()` never passes them. As a result, MCP Inspector falls back to machine names and shows hint badges with no real signal behind them.

This plan extends `ToolRegistration` to carry `?ToolAnnotations $annotations` and `?array $meta`, updates `ToolPluginBase::getRegistrations()` to build them from `getTools()` (with conservative defaults for missing hints and the plugin label as the title), updates the `mcp_server_tool_bridge` `ToolApi` derivative path to do the same using the underlying Tool API definition and config entity label, and finally threads both fields into `Builder::addTool()` from `McpServerFactory`. The example tools (`ContentLookupTool`, `EchoTool`) are updated to declare correct values so the inspector demo reflects real data.

The result: MCP clients receive accurate, spec-compliant `annotations` and `_meta`, and tools surface in inspectors and IDE pickers under a human-readable label rather than a colon-joined machine id.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
|---|---|---|
| `ToolRegistration` has no `annotations` or `meta` fields. | `ToolRegistration` carries `?ToolAnnotations $annotations` and `?array $meta`. | The SDK-level `Builder::addTool()` already accepts them; without dedicated fields the data has nowhere to flow through. |
| `ToolPluginInterface::getTools()` documents `readOnly`/`destructive`/`idempotent`/`openWorld` keys but `ToolPluginBase::getRegistrations()` ignores them. | `getRegistrations()` reads those keys plus the new `meta` key and builds a `ToolAnnotations` value object, applying conservative defaults when keys are missing. | Declared hints currently never reach clients. |
| `ToolPluginInterface` docblock does not mention `meta` or `title`. | Docblock requires `meta` (optional array) and documents that `title` is derived from the plugin label. | Make the contract explicit so plugin authors understand what flows out. |
| `McpServerFactory::registerTools()` calls `$builder->addTool(handler, name, description, inputSchema)` only. | It also passes `annotations` and `meta` from the registration. | Otherwise the new fields are still discarded at the SDK boundary. |
| `ContentLookupTool` and `EchoTool` declare hints but never see them surfaced. | Both example tools end up exposing accurate `ToolAnnotations.title` (from their plugin label) plus the four hints. | Examples are the canonical reference for plugin authors. |
| `mcp_server_tool_bridge` `ToolApi::getRegistrations()` constructs `ToolRegistration` directly, bypassing the base class, with no annotations and no derivative-specific title. | Same path emits a `ToolAnnotations` whose `title` is the bridged Tool API tool's label (or the `McpToolConfig` entity label) and whose hints come from the `ToolDefinition` (`isDestructive()`, plus the conservative defaults for the rest). | Bridge tools are the largest population of tools in real installs; without this they look anonymous in inspectors. |
| Inspector displays each tool as `plugin_id:tool_id`. | Inspector displays the plugin/derivative label; the colon-joined id remains the machine `name` used for invocation. | UX in MCP Inspector and downstream clients (IDE pickers, etc.). |

### Background

- The PHP SDK's `Mcp\Schema\ToolAnnotations` covers `title`, `readOnlyHint`, `destructiveHint`, `idempotentHint`, `openWorldHint` — exactly the fields surfaced by MCP Inspector.
- `Mcp\Schema\Tool::$meta` (alias `_meta` on the wire) is the spec-defined per-tool metadata bag. It's populated by `Builder::addTool(..., meta:)` in the installed SDK.
- The PHP SDK does not yet support a top-level `Tool.title` (added in MCP spec `2025-06-18`); `ToolAnnotations.title` is the only path available today and is the field MCP Inspector reads. When the SDK catches up, switching to top-level `title` is a one-line change in `McpServerFactory::registerTools()`.
- The PHP SDK also does not parse `CallToolRequest.params._meta`. That is **out of scope** for this plan; it requires an upstream SDK fix the user is handling separately. The plan therefore covers only `Tool._meta` (definition-side), not per-call `_meta`.
- The module is pre-release; per `AGENTS.md` no backwards-compatibility shims are needed. Adding required fields to `getTools()` rows is acceptable, but the implementation will tolerate missing keys via documented defaults to keep authoring ergonomic.

## Architectural Approach

The change is a vertical slice through three layers: plugin contract → registration data object → SDK builder call. There is no new abstraction, no new service. The bridge plugin is the only deviation because it overrides `getRegistrations()` rather than reusing the base implementation.

```mermaid
flowchart LR
    subgraph PluginLayer[Plugin layer]
        A["#[Tool] attribute<br/>(label, description)"]
        B["getTools() rows<br/>readOnly, destructive,<br/>idempotent, openWorld, meta"]
    end
    subgraph RegistrationLayer[Registration layer]
        C["ToolRegistration<br/>+annotations: ?ToolAnnotations<br/>+meta: ?array"]
    end
    subgraph SdkLayer[SDK layer]
        D["Builder::addTool(<br/>annotations: ..., meta: ...)"]
        E["Mcp\\Schema\\Tool exposed<br/>via tools/list"]
    end

    A --> C
    B --> C
    C --> D --> E
    F["ToolApi deriver<br/>+ ToolDefinition::isDestructive()"] --> C
```

### Component 1 — `ToolRegistration` data object

**Objective**: give the registration object a place to carry annotations and definition-side `_meta` so they can be passed through to the SDK.

Add two new readonly properties to `Drupal\mcp_server\Plugin\ToolRegistration`: `?ToolAnnotations $annotations = null` and `?array $meta = null`. Both default to NULL so existing constructions in tests/fixtures keep compiling. The class stays a plain immutable PHP value object with no behavior. `ToolAnnotations` is the SDK schema class (`Mcp\Schema\ToolAnnotations`) — we deliberately reuse it rather than inventing a Drupal-side mirror, because (a) it serializes to the right JSON shape for free and (b) when the SDK gains the top-level `Tool.title` we can switch without churning Drupal types.

### Component 2 — `ToolPluginInterface` / `ToolPluginBase` contract

**Objective**: codify that `getTools()` rows may include the four hints plus `meta`, document the conservative defaults, and centralize the mapping in the base class.

Update the `ToolPluginInterface::getTools()` docblock to list:
- `readOnly` (bool, optional, default `false`)
- `destructive` (bool, optional, default `true`)
- `idempotent` (bool, optional, default `false`)
- `openWorld` (bool, optional, default `true`)
- `meta` (array<string,mixed>, optional, default `null` → omitted on the wire)

In `ToolPluginBase::getRegistrations()`, build the `ToolAnnotations` object using:
- `title` ← `(string) $this->getTitle()` (the plugin attribute's `label`)
- `readOnlyHint` ← `$tool['readOnly'] ?? false`
- `destructiveHint` ← `$tool['destructive'] ?? true`
- `idempotentHint` ← `$tool['idempotent'] ?? false`
- `openWorldHint` ← `$tool['openWorld'] ?? true`

Pass both the new `annotations` and `meta` arguments into the `ToolRegistration` constructor. This is a single pass; no helper proliferation.

The defaults intentionally bias toward "this might do anything" so a plugin author who forgets to declare hints does not accidentally tell clients a destructive tool is safe. Plugin authors get a quiet upgrade — when they declare values explicitly, those win.

### Component 3 — Bridge plugin (`mcp_server_tool_bridge`)

**Objective**: ensure tools registered through `ToolApi` derivatives get the same treatment without hijacking the bridge's specialized derivative discovery.

`ToolApi` overrides `getRegistrations()`, so it has to construct `ToolAnnotations` itself. The mapping:
- `title` ← the `McpToolConfig` config entity's label (already loaded into `$config_entity`); fallback to the underlying `ToolDefinition::getLabel()` when the entity load fails.
- `destructiveHint` ← `$definition->isDestructive()` (already used in `getTools()`).
- `readOnlyHint`, `idempotentHint`, `openWorldHint` ← conservative defaults (`false`, `false`, `true`) — Tool API does not expose these signals today, and the values mirror what `getTools()` already returns.
- `meta` ← `null` for now; the bridge has no metadata to surface yet, but the path is open.

`getTools()` keeps its current shape; the new mapping happens only in `getRegistrations()`. This deliberately diverges from the base-class flow because the bridge plugin already does so today; reunifying them is out of scope.

### Component 4 — `McpServerFactory::registerTools()`

**Objective**: stop discarding annotations and `_meta` at the SDK boundary.

Single change: `$builder->addTool()` now receives `annotations: $registration->annotations` and `meta: $registration->meta` in addition to the existing arguments. `Builder::addTool()` already accepts both (verified in installed SDK `Mcp\Server\Builder::addTool()`).

### Component 5 — Example plugins

**Objective**: keep the canonical example plugins accurate so they double as documentation.

- `ContentLookupTool::getTools()` already declares `readOnly: true`, `destructive: false`, `idempotent: true`, `openWorld: false`. Verify those align with the new contract; they do — no change needed beyond confirming behavior.
- `EchoTool::getTools()` likely needs explicit hints (`readOnly: true`, `destructive: false`, `idempotent: true`, `openWorld: false`). Verify and adjust if missing.

No new example tools, no new `meta` payloads. Adding sample `meta` is deferred until a real consumer exists.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Conservative default for `destructiveHint = true` may surprise existing plugins.**
  - **Mitigation**: The example plugins already declare hints explicitly; the only "in-the-wild" plugin that doesn't is the bridge, which we update in this same plan. The default is documented in the interface docblock, and biasing toward "destructive unless told otherwise" is the safer error in either direction.
- **`ToolAnnotations.title` is a hint per the spec, not the canonical title.** Some clients may ignore it.
  - **Mitigation**: Accept it. MCP Inspector and the major IDE clients read it today. When the PHP SDK adds top-level `Tool.title` we will switch.
- **Per-call `_meta` (CallToolRequest) is silently dropped by the SDK.**
  - **Mitigation**: Explicitly out of scope for this plan; flagged for the user's separate SDK work. The plan only delivers definition-side `Tool._meta`, which the SDK fully supports.
</details>

<details>
<summary>Implementation Risks</summary>

- **Bridge plugin construction divergence.** The bridge builds `ToolRegistration` in two places (early-return paths and the success path); only the success path needs the new fields, but it's easy to miss.
  - **Mitigation**: A focused review of `ToolApi::getRegistrations()` and a kernel-level test asserting that registrations from a `tool_api` derivative carry an annotations object whose `title` matches the config entity label.
- **Unset-vs-NULL hint values.** `ToolAnnotations` distinguishes "absent" (NULL → omitted) from explicit `false`. The conservative defaults choice means we always emit the four hints, never NULL. That is the desired behavior, but reviewers should know it is intentional.
  - **Mitigation**: Note in the interface docblock and in the `ToolPluginBase` mapping that defaults are always applied; plugins that genuinely cannot characterize a tool should still pass an explicit value.
</details>

<details>
<summary>Integration Risks</summary>

- **Existing test fixtures construct `ToolRegistration` positionally.** Adding new constructor parameters at the end with defaults preserves compatibility, but reordering would break tests.
  - **Mitigation**: Append new parameters; never reorder. New parameters are nullable with default `null`.
</details>

## Success Criteria

### Primary Success Criteria

1. `tools/list` over `/_mcp` returns each tool with an `annotations` object containing `title`, `readOnlyHint`, `destructiveHint`, `idempotentHint`, and `openWorldHint`.
2. The `title` for `content_lookup:content_lookup` is `"Content Lookup"` (the plugin attribute label), and for `echo:echo` is `"Echo"`.
3. The four hint badges in MCP Inspector reflect the values declared in each plugin's `getTools()` (e.g. `Read-only ✓`, `Destructive ✗`, `Idempotent ✓`, `Open-world ✗` for `content_lookup`).
4. A tool that declares a `meta` array in `getTools()` has its values present under `_meta` in the `tools/list` response.
5. Bridge-sourced tools (`ToolApi` derivatives) display the `McpToolConfig` entity label as their inspector title, and reflect `ToolDefinition::isDestructive()` in `destructiveHint`.
6. PHPStan and PHPCS pass with no new warnings introduced by the changes.

## Self Validation

Concrete checks to run after task execution:

1. Hit the MCP HTTP endpoint with a `tools/list` request and inspect the JSON for at least the `content_lookup` tool:
   ```bash
   cd /var/www/html && vendor/bin/drush mcp:tools-list --uri=https://mcp-server.ddev.site \
     2>/dev/null || curl -s -X POST https://mcp-server.ddev.site/_mcp \
     -H 'Content-Type: application/json' \
     -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' | jq '.result.tools[] | select(.name=="content_lookup:content_lookup")'
   ```
   Expect `annotations.title == "Content Lookup"`, `readOnlyHint == true`, `destructiveHint == false`, `idempotentHint == true`, `openWorldHint == false`.
2. If `_meta` was added to one of the example tools as part of validation (or to a temporary fixture in a kernel test), assert it appears as `_meta` on the wire.
3. For the bridge: create a test `McpToolConfig` entity bound to a real `tool` plugin, fetch `tools/list`, and assert the derivative's `annotations.title` equals the config entity's label and `annotations.destructiveHint` equals the underlying `ToolDefinition::isDestructive()`.
4. Open MCP Inspector against the local `/_mcp` endpoint, click `content_lookup:content_lookup`, and capture a screenshot showing the four badges populated and the human-readable label visible (where the inspector shows it). Compare against `1.png` in the working tree.
5. Run the full test suite:
   ```bash
   cd /var/www/html && vendor/bin/phpunit \
     web/modules/contrib/mcp_server/tests/ \
     web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ \
     web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/
   ```
6. Run the linters:
   ```bash
   cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/
   cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/
   ```

## Documentation

Required updates:

- `references/tools/index.md` (and any sub-page covering the `#[Tool]` attribute or `getTools()` contract): document the four hint keys, the `meta` key, the conservative defaults, and the fact that the plugin label becomes the human-readable title via `ToolAnnotations.title` until the SDK exposes top-level `Tool.title`.
- `AGENTS.md`: no change required. The architecture-reference section already points to `references/tools/index.md`; that file is where the contract changes belong.
- No README changes — this is internal plumbing, not a user-facing feature surface.

## Resource Requirements

### Development Skills

- Drupal 11 plugin system (attributes, plugin managers, derivatives).
- PHP 8.3 idioms (readonly properties, named arguments).
- Familiarity with the MCP spec around `ToolAnnotations` and `_meta`.
- Working knowledge of `mcp/sdk` `Builder` and `Schema\Tool`.

### Technical Infrastructure

- Existing project tooling: PHPUnit, PHPCS (Drupal/DrupalPractice), PHPStan with `mglaman/phpstan-drupal`.
- A running DDEV environment with the `mcp_server`, `mcp_server_examples`, and `mcp_server_tool_bridge` modules enabled, for end-to-end inspector validation.

## Notes

- Out of scope (per user instruction): top-level `Tool.title` (SDK gap) and `CallToolRequest.params._meta` parsing (SDK gap). These will be handled by the user upstream.
- The `meta` key on `getTools()` is intentionally minimal: it is a free-form array passed through verbatim. No validation, no canonical fields. Specific consumers can introduce their own keys without coordination.

---

**Note**: Manually archived on 2026-04-29
