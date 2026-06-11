---
id: 35
summary: "Unpin mcp/sdk from ^0.1.0 and upgrade the mcp_server module and sub-modules to ^0.4.0, rewriting call sites directly with no BC layer"
created: 2026-04-19
---

# Plan: Upgrade `mcp/sdk` Composer Dependency to `^0.4.0`

## Original Work Order

> Unpin the MCP SDK and upgrade to the latest version

## Plan Clarifications

| Question | Answer |
|----------|--------|
| Target SDK version constraint? | Pin to `^0.4.0`. |
| Strategy for API changes between 0.1 and 0.4? | Rewrite call sites directly; no adapter or compatibility shim (consistent with the module's no-BC policy). |
| Required verification bar? | `phpunit` + `phpcs` + `phpstan` green; HTTP `/_mcp` exercised against a real MCP client; Drush STDIO transport exercised end-to-end. OAuth2 per-tool flows are explicitly out of scope for verification. |
| Docs scope? | Refresh `references/sdk/*.md` in this plan; do not defer. |

## Executive Summary

The `mcp_server` module currently pins `mcp/sdk` at `^0.1.0`, which locks the project to the SDK's initial release line and blocks adoption of upstream bug fixes, protocol spec updates, and features shipped in the 0.2, 0.3, and 0.4 minor lines. Because the SDK is pre-1.0, each minor line is free to break its public surface, so a constraint bump is not mechanical: call sites across the core module and two sub-modules must be migrated to whatever contracts `mcp/sdk v0.4.0` actually ships.

This plan defines the work to unpin and re-pin the Composer constraint to `^0.4.0` and rewrite every in-tree call site against that surface. Consistent with the module's pre-release status and the explicit no-backwards-compatibility rule in `AGENTS.md`, the approach is a direct rewrite — no adapter classes, no dual-version shims, no deprecation path. Reference documentation under `references/sdk/` is updated in lockstep so the assistant-facing architecture notes describe the SDK classes actually in use rather than the 0.1-era ones.

The expected outcome is a module that builds cleanly against the latest SDK, continues to negotiate MCP over both HTTP (`/_mcp`) and Drush STDIO, retains parity in its existing test coverage, and unblocks coexistence with downstream projects that have already moved past the 0.1 line.

## Context

### Current State vs Target State

| Current State | Target State | Why? |
|---------------|--------------|------|
| `composer.json` pins `mcp/sdk: ^0.1.0`. | `composer.json` pins `mcp/sdk: ^0.4.0`. | The 0.1 line is unmaintained relative to upstream; minors are breaking and must be chosen deliberately. |
| Call sites in core + `mcp_server_tool_bridge` + `mcp_server_examples` target the 0.1 SDK surface. | All call sites compile and pass tests against the 0.4 SDK surface. | Minor releases between 0.1 and 0.4 are permitted to break the public API; mechanical update is insufficient. |
| `references/sdk/*.md` describes 0.1-era classes and integration points. | `references/sdk/*.md` describes the classes and integration points actually shipped by `^0.4.0`. | Assistant-facing references must match the code to remain useful during maintenance. |
| Automated verification (`phpunit`, `phpcs`, `phpstan`) passes against 0.1. | Same three checks pass against 0.4 with no new suppressions. | Preserve the project's quality bar across the upgrade. |
| HTTP `/_mcp` and Drush STDIO transports are known-working under 0.1. | Both transports are exercised end-to-end against a real MCP client on 0.4. | Transport behavior is the load-bearing integration surface the SDK governs; a compiling build is not proof. |

### Background

`mcp/sdk` is pre-1.0, so SemVer allows each 0.x minor to break its public contract. The jump from 0.1 to 0.4 therefore spans up to three intentionally breaking boundaries, and the specific deltas must be discovered from the upstream changelog and source at <https://github.com/modelcontextprotocol/php-sdk> rather than assumed.

The module's own `AGENTS.md` explicitly forbids backwards-compatibility layers and migrations because the module itself is pre-release. That rule governs this plan: call sites are updated in place against the new surface, with no dual-mode code paths.

SDK symbols are imported across thirteen non-archive files in the module. They are split across the core module (`src/`), `mcp_server_tool_bridge`, and `mcp_server_examples`; the `mcp_server_oauth` sub-module is not a direct SDK consumer but shares the dependency graph and must be checked. The surface in use spans server construction (`Mcp\Server`, `Mcp\Server\Builder`), transports (`StreamableHttpTransport`, `StdioTransport`), session storage (`SessionStoreInterface`, `SessionInterface`), a custom tool-call handler that bypasses SDK dispatch (`RequestHandlerInterface`, `ClientGateway`, `CallToolRequest`, `CallToolResult`, JSON-RPC DTOs, `TextContent`), capability loaders (`Mcp\Capability\Registry\Loader\LoaderInterface`, `RegistryInterface`, `Mcp\Schema\Prompt`, `PromptArgument`), and completion providers (`Mcp\Capability\Completion\ProviderInterface`). The breadth of this surface, combined with the custom dispatch path in `CustomCallToolHandler`, is why a straight `composer update` is not a viable strategy.

## Architectural Approach

The upgrade is organized as three interdependent components: a dependency + changelog audit that produces the migration map; a call-site rewrite across core and both SDK-consuming sub-modules; and a documentation refresh that resynchronizes `references/sdk/` with the shipped classes. Verification spans automated suites and two real-transport smoke checks.

```mermaid
graph TD
    A[Composer constraint bump<br/>^0.1.0 -> ^0.4.0] --> B[Upstream 0.1 -> 0.4 audit<br/>changelog + source diff]
    B --> C[Call-site rewrite<br/>core src/]
    B --> D[Call-site rewrite<br/>mcp_server_tool_bridge]
    B --> E[Call-site rewrite<br/>mcp_server_examples]
    B --> F[references/sdk/*.md refresh]
    C --> G[Automated verification<br/>phpunit + phpcs + phpstan]
    D --> G
    E --> G
    G --> H[HTTP /_mcp end-to-end<br/>real MCP client]
    G --> I[Drush STDIO end-to-end]
    F --> J[Docs review]
```

### Dependency Bump and Upstream Audit

**Objective**: Establish a concrete migration map from the 0.1 surface in use to the 0.4 surface actually shipped, so rewrites are targeted rather than exploratory.

The Composer constraint in the module's root `composer.json` is moved to `^0.4.0`, and `composer update mcp/sdk --with-all-dependencies` is run to resolve against the module's real dependency graph (which includes `drupal/tool` and, transitively via the site, `simple_oauth`). The upstream changelog and tag-to-tag source diffs for 0.1 → 0.2 → 0.3 → 0.4 are audited to produce a list of: renamed or moved classes/interfaces, changed method signatures, removed symbols, new required parameters, and any semantic changes in DTOs (JSON-RPC envelopes, `CallToolRequest`/`CallToolResult`, content types, session contracts). That map is the input to the rewrite components; no rewrite is attempted without it.

### Call-Site Rewrite Across Core and Sub-Modules

**Objective**: Bring every in-tree consumer of `mcp/sdk` onto the 0.4 surface in a single coherent pass, with no conditional compatibility logic.

The rewrite covers the thirteen known consumer files, grouped by role: server construction and transports (`McpServerFactory`, `McpServerController`, `McpServerCommands`); custom dispatch and session (`CustomCallToolHandler`, `DatabaseSessionStore`); plugin contracts that expose SDK types to tool authors (`ToolPluginInterface`, `ClientGatewayAwareInterface`, `McpToolSamplingTrait`); capability loaders and completion providers (`PromptConfigLoader`, `ChainedCompletionProvider`, `PluginProviderAdapter`); and sub-module consumers (`ToolApi` in `mcp_server_tool_bridge`, the kernel test fixture there, and `EchoTool`/`ContentLookupTool` in `mcp_server_examples`). The rewrite preserves the module's existing architectural choices — notably the custom tool-call handler that bypasses SDK dispatch — and does not introduce new abstractions solely to ease the version jump. Where an SDK symbol has moved namespace or changed shape, consumers are updated to use the new symbol directly. `eval()` and runtime string-generated code remain prohibited per the module's own rules.

### Reference Documentation Refresh

**Objective**: Keep the assistant-facing `references/sdk/*.md` aligned with the SDK actually in use, so future maintenance reads against reality.

Every file under `references/sdk/` is re-read against the rewritten call sites and the 0.4 SDK source. Class names, namespaces, method signatures, and integration points described in prose are updated to match. Sections that reference behaviors only present in 0.1 are removed rather than annotated. If the top-level `AGENTS.md` "When working with how the MCP server is built…" pointer list references files that are renamed or removed, those pointers are updated; otherwise `AGENTS.md` is left alone.

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **Silent behavioral changes in SDK DTOs**: A 0.4 DTO may retain the same class name and signature as 0.1 but serialize or validate differently (for example, JSON-RPC envelopes, `CallToolRequest`/`CallToolResult`, or content-type discriminators). The code compiles, the unit tests pass, and the protocol breaks on the wire.
    - **Mitigation**: Treat the two end-to-end transport checks (HTTP and STDIO) against a real MCP client as hard gates, not optional. Inspect the actual JSON on the wire for `tools/list` and `tools/call` against a known-good reference, not only the returned PHP objects.
- **Custom dispatch path drifts from SDK expectations**: `CustomCallToolHandler` deliberately bypasses SDK dispatch. If 0.4 changes the `RequestHandlerInterface` contract or the invariants the dispatcher assumes, the handler can look correct in isolation while violating the new contract.
    - **Mitigation**: Audit `RequestHandlerInterface` and the dispatcher call flow in the 0.4 source as part of the upstream audit, not only the symbols the handler imports. Assert the handler's return shape matches what the 0.4 dispatcher expects.

</details>

<details>
<summary>Implementation Risks</summary>

- **Test coverage gap for transports**: The automated suite exercises handler and plugin logic, not the `StreamableHttpTransport` or `StdioTransport` wire behavior. A passing suite does not prove the transports still negotiate.
    - **Mitigation**: The Self Validation section makes the two transport checks mandatory and names the tools used for each. They are not substitutable with additional unit tests.
- **Cascade into `mcp_server_oauth`**: Although OAuth flows are not a verification gate, the sub-module shares the composer graph and may consume SDK types transitively through event subscribers or the authorization pipeline. An upgrade that builds for core can still leave `mcp_server_oauth` broken.
    - **Mitigation**: Include `mcp_server_oauth` in the `phpunit` and `phpstan` runs (the project's existing commands already do this) and grep the sub-module for `Mcp\\` imports as part of the audit so any drift is caught at static-analysis time rather than runtime.

</details>

<details>
<summary>Integration Risks</summary>

- **Dependency resolver conflicts**: `drupal/tool`, `simple_oauth`, and any other packages in the site's composer graph may carry their own constraints on `mcp/sdk` or on shared transitive dependencies. A bump to `^0.4.0` can fail to resolve or force an unrelated package downgrade.
    - **Mitigation**: Run the update with `--with-all-dependencies` and review the resolver output for unexpected downgrades before committing the lockfile change. If a real conflict surfaces, surface it as a blocker rather than relaxing `minimum-stability` or pinning around it.
- **Documentation drift risk**: If the call-site rewrite lands before the `references/sdk/` refresh, the repository is briefly in a state where the assistant-facing docs actively mislead future work.
    - **Mitigation**: Treat the documentation refresh as part of the same logical change set as the rewrite, not as follow-up work.

</details>

## Success Criteria

### Primary Success Criteria

1. `composer.json` at the module root declares `"mcp/sdk": "^0.4.0"` and `composer install` resolves without errors against the project's existing dependency graph.
2. A repository-wide search finds no references to SDK symbols that have been removed or renamed in 0.4; every `use Mcp\\...` import resolves against the installed 0.4 package.
3. `phpunit` passes for `web/modules/contrib/mcp_server/tests/`, `modules/mcp_server_tool_bridge/tests/`, and `modules/mcp_server_oauth/tests/` with no new skips or suppressions attributable to this upgrade.
4. `phpcs --standard=Drupal,DrupalPractice` and `phpstan analyse` both pass for `web/modules/contrib/mcp_server/` with no new suppressions.
5. An HTTP MCP client negotiates against `/_mcp`, calls `tools/list`, and successfully invokes at least one tool via `tools/call`, returning a well-formed result.
6. The Drush STDIO transport starts, completes MCP initialization, and handles a `tools/list` request end-to-end.
7. `references/sdk/*.md` describes the classes, namespaces, and integration points shipped by `mcp/sdk ^0.4.0` as used by the module; no prose references 0.1-only symbols.

## Self Validation

Execute each step from the site root `/var/www/html` unless noted. Each step is a hard gate; a failure blocks sign-off.

1. **Dependency resolution**: Run `composer show mcp/sdk` and confirm the installed version satisfies `^0.4.0` (first line should report `versions : * 0.4.x`). Inspect `composer.lock` diff to confirm no unrelated package was silently downgraded.
2. **Static analysis**: Run `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` and confirm a clean exit. No new `@phpstan-ignore` annotations compared to pre-upgrade.
3. **Coding standards**: Run `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/` and confirm a clean exit.
4. **Automated tests**: Run `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/` and confirm all tests pass.
5. **Removed-symbol sweep**: Using Grep over `web/modules/contrib/mcp_server/`, confirm no imports reference SDK symbols absent from the installed 0.4 package. The set of removed symbols is the output of the upstream audit and must be explicitly checked — an empty grep for each one is the evidence.
6. **HTTP transport end-to-end**: With the site running, connect an MCP client against `http://<site>/_mcp` (MCP Inspector at `@modelcontextprotocol/inspector` is the designated tool). Complete `initialize`, call `tools/list`, and invoke a shipped example tool via `tools/call`. Capture the request/response JSON and confirm it is well-formed and matches the MCP spec version the SDK negotiates.
7. **STDIO transport end-to-end**: Run `vendor/bin/drush mcp:server` (the module's Drush STDIO entry point) and, over stdin, send an `initialize` frame followed by `tools/list`. Confirm framed JSON-RPC responses are emitted on stdout and that the session terminates cleanly.
8. **Cache rebuild**: Run `vendor/bin/drush cache:rebuild` after the upgrade and confirm no errors are logged; plugin discovery over the rewritten `ToolPluginInterface` and `ClientGatewayAwareInterface` must succeed.
9. **Docs cross-check**: Open each file under `web/modules/contrib/mcp_server/references/sdk/` and confirm every class/namespace referenced in prose exists in the installed 0.4 package.

## Documentation

`references/sdk/*.md` must be updated as part of this plan; the refresh is an in-scope component, not a follow-up. Update every file under `web/modules/contrib/mcp_server/references/sdk/` so class names, namespaces, method references, and integration narratives match the 0.4 surface in use. Remove prose describing 0.1-only behaviors rather than annotating them.

`AGENTS.md` at the module root is updated only if the "When working with how the MCP server is built…" pointer section references a `references/sdk/` file that has been renamed, removed, or whose scope has materially changed. If all pointers remain accurate, `AGENTS.md` is left unchanged. No other documentation (the top-level site `AGENTS.md`, sub-module `AGENTS.md` files, or `README.md` files) is expected to require changes from this upgrade; if the audit surfaces one, update it in the same change set.

## Resource Requirements

### Development Skills

- Working knowledge of the MCP protocol and the `mcp/sdk` PHP implementation, sufficient to read the upstream changelog and source diffs across three minor boundaries.
- Drupal 11 module development experience, including the plugin system, config entities, event subscribers, and Drush command integration.
- Comfort reading JSON-RPC traffic on the wire and debugging transport-level issues.

### Technical Infrastructure

- PHP 8.3+ runtime matching the module's declared requirement.
- Composer for dependency resolution.
- Drush, for the STDIO transport verification step.
- A working MCP client capable of speaking Streamable HTTP (MCP Inspector, `@modelcontextprotocol/inspector`, is the designated tool for this plan's verification).
- Access to the upstream `modelcontextprotocol/php-sdk` repository for changelog and source inspection.

## Notes

The module's `AGENTS.md` explicitly forbids `eval()` and runtime generation of code strings for SDK integration. That constraint applies unchanged to this upgrade: no part of the rewrite may introduce dynamic code generation, even if upstream 0.4 examples demonstrate such patterns.

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### Dependency Diagram

```mermaid
graph TD
    T1[Task 001: Bump + audit] --> T2[Task 002: Rewrite core src/]
    T1 --> T3[Task 003: Rewrite tool bridge]
    T1 --> T4[Task 004: Rewrite examples]
    T2 --> T3
    T2 --> T4
    T2 --> T5[Task 005: Refresh references/sdk docs]
    T3 --> T5
    T4 --> T5
    T2 --> T6[Task 006: phpunit + phpcs + phpstan]
    T3 --> T6
    T4 --> T6
    T6 --> T7[Task 007: Transport end-to-end]
```

### ✅ Phase 1: Dependency bump and upstream audit
**Parallel Tasks:**
- ✔️ Task 001: Bump `mcp/sdk` to `^0.4.0` and produce the upstream migration map. `completed`

### ✅ Phase 2: Core call-site rewrite
**Parallel Tasks:**
- ✔️ Task 002: Rewrite `mcp/sdk` call sites in core `src/` (depends on: 001). `completed`

### ✅ Phase 3: Sub-module call-site rewrites
**Parallel Tasks:**
- ✔️ Task 003: Rewrite `mcp/sdk` call sites in `mcp_server_tool_bridge` (depends on: 001, 002). `completed`
- ✔️ Task 004: Rewrite `mcp/sdk` call sites in `mcp_server_examples` (depends on: 001, 002). `completed`

### ✅ Phase 4: Documentation and automated verification
**Parallel Tasks:**
- ✔️ Task 005: Refresh `references/sdk/*.md` against the rewritten 0.4 call sites (depends on: 002, 003, 004). `completed`
- ✔️ Task 006: Run `phpunit` + `phpcs` + `phpstan` and close regressions (depends on: 002, 003, 004). `completed`

### ✅ Phase 5: Transport end-to-end verification
**Parallel Tasks:**
- ✔️ Task 007: End-to-end transport verification (HTTP `/_mcp` + Drush STDIO) (depends on: 006). `completed`

### Post-phase Actions

Validation gates from `.ai/task-manager/config/hooks/POST_PHASE.md` run after each phase. Phase 5 doubles as the hard acceptance gate: both transports must complete a real MCP conversation before the plan is considered done.

### Execution Summary
- Total Phases: 5
- Total Tasks: 7

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-19

### Results

`mcp/sdk` upgraded from `^0.1.0` to `^0.4.0` across the module and both
sub-modules. Installed version: `v0.4.0`. Call-site rewrites were
minimal because the 0.4 surface is mostly unchanged or additively
compatible with the 0.1 surface the module consumes:

- **Composer**: `composer.json` (module root + site root) repinned to
  `^0.4.0`. `composer.lock` resolved cleanly; only transitive change is
  `symfony/polyfill-uuid` 1.35 → 1.36.
- **Core src/**: two source edits — `McpServerFactory::registerPrompts()`
  switched from `addLoaders()` (now `iterable`) to the singular
  `addLoader()`; `CustomCallToolHandler::handle()` dropped the dead
  `?? []` on `$request->arguments`.
- **Sub-modules**: `mcp_server_tool_bridge` dropped a stale
  `@phpstan-ignore property.notFound` that 0.4's wider schema no longer
  triggers. `mcp_server_examples` required no edits.
- **Docs**: `references/sdk/index.md` and `sdk-classes.md` re-pinned to
  `^0.4.0`, plus an expanded SDK-symbol table. `client-sampling.md`
  snippet corrected to match the actual `executeTool()` signature.
- **Automated verification**: `phpunit` (11 tests / 85 assertions),
  `phpcs`, `phpstan`, `drush cache:rebuild` — all green with no new
  suppressions.
- **Transport verification**: MCP Inspector CLI (`@modelcontextprotocol/
  inspector`) drove `initialize` → `tools/list` → `tools/call` against
  `/_mcp`; `drush mcp:server` drove `initialize` → `notifications/
  initialized` → `tools/list` on STDIO. Both negotiated MCP protocol
  version `2025-06-18`. Transcripts archived under
  `.ai/task-manager/plans/35--upgrade-mcp-sdk/verification/`.

### Noteworthy Events

- **Root `composer.json` also had to be bumped.** The module's
  `composer.json` constraint was insufficient because the Drupal site
  root constraint wins during resolution. Both were moved to `^0.4.0`.
- **Upstream license changed MIT → Apache-2.0** for `mcp/sdk` between
  0.1 and 0.4. Both permissive, GPLv2+-compatible; noted in the
  migration map for future third-party-notice attribution.
- **Drush command relocation (surfaced during task 007).** The STDIO
  command class was never discovered under Drush 13 because it lived
  at `src/Commands/McpServerCommands.php` with a `drush.command`
  service tag — Drush 12+ requires `src/Drush/Commands/` with namespace
  `\Drupal\<module>\Drush\Commands\...` and ignores the service tag for
  Drupal modules. The class was moved to the supported path, switched
  to `AutowireTrait` + `#[Autowire]` for DI, and the obsolete service
  entry was dropped. This was orthogonal to the SDK upgrade but
  blocked the STDIO verification gate.
- **Migration map was accurate.** No drift was discovered during the
  rewrite; tasks 002–004 only applied the concrete actions the map
  predicted, plus a single `@phpstan-ignore` that PHPStan now refuses
  to leave orphaned.
- **`CustomCallToolHandler` dispatch-bypass invariant preserved.** In
  0.4, `Builder::build()` still prepends user-registered request
  handlers before SDK built-ins, so the custom handler continues to
  short-circuit `tools/call` before the SDK's own `CallToolHandler`
  runs. The SDK's handler now validates `inputSchema` via
  `SchemaValidator` and injects `_session`/`_request` reserved keys;
  our handler inherits neither because it bypasses dispatch.

### Necessary follow-ups

- **Consider adopting 0.4 additive features.** `CallToolResult` gained
  `structuredContent` and `_meta`; `Builder::addTool()` gained `icons`
  and `outputSchema`. None are required, but tool authors who want to
  surface richer results or UI-friendly icons could consume them.
- **Consider input-schema validation in `CustomCallToolHandler`.** The
  SDK's `CallToolHandler` in 0.4 validates tool arguments against the
  registered `inputSchema`; our custom handler does not. Parity would
  shift validation failures from opaque PHP errors into well-formed
  `CallToolResult::error(...)` payloads.
- **OAuth2 end-to-end flows were explicitly out of scope** for this
  plan's verification. They were verified only at the static-analysis
  and unit-test level. A separate plan should drive a real OAuth2
  negotiation against a live provider before the next release.
