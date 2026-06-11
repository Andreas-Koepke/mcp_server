---
id: 33
summary: "Populate mcp_server_examples with working tools, prompts, and resource config so the module provides out-of-the-box examples on install"
created: 2026-04-18
---

# Plan: Populate mcp_server_examples with working examples

## Original Work Order

> From the contents of .claude/plans/delightful-booping-blum.md — populate `mcp_server_examples` with working examples (tools, prompts, resource template config) so that enabling the module immediately provides visible MCP functionality. Move prompt configs from the test module, create MCP-native tool plugins, ship resource template config, and update affected tests.

## Executive Summary

When a user enables `mcp_server_examples`, nothing visible happens — no prompts, tools, or active resource templates appear. The module only contributes plugin code (resource templates, completion providers) that must be separately configured. Meanwhile, the test module `mcp_server_test` doubles as an informal examples repository with 8 prompt configs and Tool API tools that serve as both test fixtures and demonstrations.

This plan splits that dual role: example content moves into `mcp_server_examples/config/install/` (prompts, resource config) and new MCP-native tool plugins are created there, while `mcp_server_test` is slimmed down to only what bridge/OAuth tests actually need. After implementation, `drush en mcp_server_examples` immediately surfaces prompts, tools, and resources.

## Context

### Current State vs Target State

| Aspect | Current State | Target State | Why? |
|--------|--------------|--------------|------|
| Example tools | None in `mcp_server_examples` | 2 MCP-native tools (EchoTool, ContentLookupTool) | Users need working tool examples to understand the plugin API |
| Prompt configs | 8 configs in test module only | 8 configs ship via `mcp_server_examples/config/install/` | Prompts should be visible on module install, not hidden in test fixtures |
| Resource template | Must be manually configured | Ships enabled via `config/install/mcp_server.resource_plugins.yml` | `ContentEntityResourceTemplate` should work out of the box |
| Test module scope | Contains examples + test fixtures (mixed concerns) | Only test fixtures (Tool API tools for bridge tests, test completion providers) | Separation of concerns — examples belong in examples |
| `McpServerFunctionalTest` | Installs `mcp_server_test` + `mcp_server_tool_bridge` | Installs `mcp_server_examples` | Tests should exercise the real examples, not test-only fixtures |
| `McpServerExamplesFunctionalTest` | Manually creates resource config in setUp | Config ships via install; test adds prompt/tool assertions | Leaner test setup, broader coverage |

### Background

- `mcp_server_test` is a hidden test module under `tests/modules/`. Its prompt configs and Tool API tools currently serve as the only practical examples of MCP functionality, but users never see them.
- The new tools use the **MCP-native** plugin system (`#[Tool]` attribute from `mcp_server`, extending `ToolPluginBase`) — NOT the Tool API bridge. This avoids requiring `mcp_server_tool_bridge` as a dependency and demonstrates the module's own tool plugin system.
- Bridge tests (`CustomCallToolHandlerTest`, `McpToolConfigDeriverTest`, `McpServerOAuthTest`) all create their `McpToolConfig` entities **programmatically** in setUp — they do NOT rely on `mcp_server_test/config/install/` files. Removing those files is safe.
- The `multi_provider_prompt` config currently references `test_static` and `test_query` completion providers (from `mcp_server_test`). When moved to examples, these change to `static_list` and `entity_query` (from `mcp_server_examples`).

## Architectural Approach

```mermaid
graph TB
    subgraph "mcp_server_examples (after)"
        E1[EchoTool.php] --> TP[ToolPluginBase]
        E2[ContentLookupTool.php] --> TP
        E3[8 prompt configs]
        E4[resource_plugins.yml]
        E5[StaticListCompletionProvider]
        E6[EntityQueryCompletionProvider]
        E7[ContentEntityResourceTemplate]
    end

    subgraph "mcp_server_test (after)"
        T1[ExampleTool - Tool API]
        T2[SamplingTestTool - Tool API]
        T3[NodeSummaryTool - Tool API]
        T4[TestStaticCompletionProvider]
        T5[TestQueryCompletionProvider]
    end

    subgraph "Tests"
        F1[McpServerFunctionalTest] -->|installs| E1
        F2[McpServerExamplesFunctionalTest] -->|installs| E7
        F3[CustomCallToolHandlerTest] -->|creates config for| T1
        F4[McpToolConfigDeriverTest] -->|references| T1
        F5[McpServerOAuthTest] -->|creates config for| T1
    end
```

### MCP-Native Tool Plugins

**Objective**: Provide two self-contained tool examples that demonstrate the `ToolPluginBase` API without bridge dependencies.

**EchoTool** (`modules/mcp_server_examples/src/Plugin/Tool/EchoTool.php`):
- Plugin ID: `echo`, no module dependencies
- Implements `getTools()` returning a single tool with `message` (string, required) and `prefix` (string, optional) inputs
- `executeTool()` returns the prefixed message
- `isEnabled()` returns `TRUE` (override the base class default of `FALSE`)
- Read-only, no service dependencies beyond base class

**ContentLookupTool** (`modules/mcp_server_examples/src/Plugin/Tool/ContentLookupTool.php`):
- Plugin ID: `content_lookup`, module_dependencies: `['node']`
- Implements `getTools()` with `node_id` (integer, required) input
- `executeTool()` loads node by ID, checks entity access, returns title + body text
- Overrides `create()` constructor to inject `EntityTypeManagerInterface`
- `checkAccess()` requires `access content` permission
- `isEnabled()` returns `TRUE`

Key implementation details per `ToolPluginBase`:
- `getRegistrations()` formats mcpName as `pluginId:toolId` (e.g., `echo:echo`)
- `getTools()` and `executeTool()` are abstract — must be implemented from scratch
- Constructor must call `parent::__construct($configuration, $plugin_id, $plugin_definition, $currentUser)`

### Prompt Config Migration

**Objective**: Ship 8 prompt configs via `config/install/` so prompts are visible on module install.

Copy 7 files **unchanged** from `tests/modules/mcp_server_test/config/install/` to `modules/mcp_server_examples/config/install/`:
- `mcp_server.mcp_prompt_config.tennis_tip_basic.yml`
- `mcp_server.mcp_prompt_config.match_strategy.yml`
- `mcp_server.mcp_prompt_config.serve_technique.yml`
- `mcp_server.mcp_prompt_config.audio_coaching.yml`
- `mcp_server.mcp_prompt_config.comprehensive_lesson.yml`
- `mcp_server.mcp_prompt_config.tennis_resources.yml`
- `mcp_server.mcp_prompt_config.test_with_args.yml`

Copy **with modifications**:
- `mcp_server.mcp_prompt_config.multi_provider_prompt.yml` — change `plugin_id: test_static` → `static_list` and `plugin_id: test_query` → `entity_query`

### Resource Template Config

**Objective**: Auto-enable `ContentEntityResourceTemplate` on module install.

Create `modules/mcp_server_examples/config/install/mcp_server.resource_plugins.yml`:
```yaml
plugins:
  - id: content_entity
    enabled: true
    configuration:
      enabled: true
      require_canonical_url: true
      denied_entity_types: []
```

The `mcp_server.` prefix is valid — submodules commonly install parent module config. Drupal skips this file if the config already exists (e.g., admin previously configured it).

### Test Module Cleanup

**Objective**: Remove moved configs from `mcp_server_test`, keep only bridge test fixtures.

- Delete all 10 files in `tests/modules/mcp_server_test/config/install/` (8 prompt configs + 2 tool bridge configs) and the directory
- Remove `mcp_server_tool_bridge:mcp_server_tool_bridge` from `mcp_server_test.info.yml` dependencies (no bridge configs remain; keep `tool:tool` for Tool API plugins)
- Keep: ExampleTool, SamplingTestTool, NodeSummaryTool, TestStaticCompletionProvider, TestQueryCompletionProvider, schema file

### Test Updates

**McpServerFunctionalTest** (`tests/src/Functional/McpServerFunctionalTest.php`):
- Install `mcp_server_examples` instead of `mcp_server_tool_bridge` + `mcp_server_test`
- Add `jsonapi` and `serialization` to `$modules`
- Rename `assertSamplingToolIsDiscoverable()` → `assertExampleToolIsDiscoverable()` — look for the echo tool's mcpName (e.g., `echo:echo`) and assert `message` in inputSchema properties
- `assertEntityQueryCompletionProvider()` — change provider ID from `test_query` to `entity_query`

**McpServerExamplesFunctionalTest** (`modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php`):
- Remove manual `mcp_server.resource_plugins` config setup from `setUp()` (now ships via config/install)
- Add `access mcp server prompts` permission to anonymous role
- Add prompt assertion — verify prompts appear in `prompts/list`
- Add tool assertion — verify echo + content_lookup tools appear in `tools/list`

### Module Dependency Update

Add `drupal:node` to `modules/mcp_server_examples/mcp_server_examples.info.yml` dependencies (required by ContentLookupTool and by the `entity_query` completion provider's test node fixtures). Result:
```yaml
dependencies:
  - mcp_server:mcp_server
  - drupal:jsonapi
  - drupal:node
```

## Risk Considerations and Mitigation Strategies

<details>
<summary>Technical Risks</summary>

- **`entity_query` vs `test_query` behavior difference**: `test_query` returns hardcoded mock URLs; `entity_query` performs real entity queries. The existing test creates a node and searches for it, so the real provider should return a matching result. The `assertStringContainsString('http', $url)` assertion works with absolute URLs from either provider.
    - **Mitigation**: Run the full test suite after implementation; if URL generation fails, add `path`/`path_alias` modules to the test's `$modules` list.

- **`mcp_server.resource_plugins` config ownership**: Config prefixed `mcp_server.` but installed by `mcp_server_examples`. Valid Drupal pattern but could cause confusion during config export.
    - **Mitigation**: This is standard Drupal practice (e.g., `views` configs installed by submodules). No action needed.
</details>

<details>
<summary>Implementation Risks</summary>

- **Tool mcpName format**: `ToolPluginBase::getRegistrations()` creates names as `pluginId:toolId`. Ensure `getTools()` returns consistent `id` values and that test assertions match the resulting mcpName.
    - **Mitigation**: Check the actual mcpName in test output if assertions fail; adjust `getTools()` sub-tool ID accordingly.

- **`isEnabled()` must be overridden**: `ToolPluginBase::defaultConfiguration()` sets `enabled: FALSE`. Without the override, tools won't appear in registrations.
    - **Mitigation**: Both tool classes explicitly override `isEnabled()` to return `TRUE`.
</details>

## Success Criteria

### Primary Success Criteria

1. All existing tests pass: `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
2. `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/` passes with no errors
3. `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/` passes
4. After `drush en mcp_server_examples`, prompts, tools, and resource templates are all visible via MCP protocol

## Self Validation

1. Run the full test suite: `cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
2. Run linting: `cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/`
3. Run static analysis: `cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/`
4. Rebuild caches and install the module on a clean site: `cd /var/www/html && vendor/bin/drush cache:rebuild && vendor/bin/drush en mcp_server_examples`
5. Verify tools are listed: `cd /var/www/html && vendor/bin/drush mcp:call tools/list` — confirm `echo` and `content_lookup` tools appear
6. Verify prompts are listed: `cd /var/www/html && vendor/bin/drush mcp:call prompts/list` — confirm prompt configs appear
7. Verify resource templates: `cd /var/www/html && vendor/bin/drush mcp:call resources/list` — confirm `content_entity` resource template appears

## Documentation

- **AGENTS.md**: No changes needed — the architecture reference already points to `modules/mcp_server_examples/` for completion providers and resource templates. Tools now live there too, which is consistent.
- **README.md** in `mcp_server_examples`: Update to document the new tool plugins and the fact that prompt configs ship on install.

## Resource Requirements

### Development Skills

- Drupal plugin system (PHP attributes, ContainerFactoryPluginInterface)
- MCP protocol tool registration and execution
- Drupal config entity install patterns

### Technical Infrastructure

- PHPUnit functional test runner with Drupal kernel
- PHP 8.3+ with strict types
- `mcp/sdk ^0.1.0` (already a project dependency)

## Dependency Diagram

```mermaid
graph TD
    001[Task 1: Create tool plugins] --> 004[Task 4: Update tests]
    002[Task 2: Migrate configs] --> 003[Task 3: Clean up test module]
    002 --> 004
    003 --> 004
```

## Execution Blueprint

**Validation Gates:**
- Reference: `/config/hooks/POST_PHASE.md`

### ✅ Phase 1: Foundation — Tool Plugins and Config Migration
**Parallel Tasks:**
- ✔️ Task 1: Create MCP-native tool plugins and update module dependencies
- ✔️ Task 2: Migrate prompt configs and create resource template config

### ✅ Phase 2: Test Module Cleanup
**Parallel Tasks:**
- ✔️ Task 3: Clean up mcp_server_test module (depends on: 2)

### ✅ Phase 3: Test Updates and Validation
**Parallel Tasks:**
- ✔️ Task 4: Update functional tests for new examples (depends on: 1, 2, 3)

### Post-phase Actions

Run full validation suite after Phase 3 completes.

### Execution Summary
- Total Phases: 3
- Total Tasks: 4

## Execution Summary

**Status**: ✅ Completed Successfully
**Completed Date**: 2026-04-18

### Results
- Added two MCP-native tool plugins to `mcp_server_examples`:
  `EchoTool` (plugin id `echo`) and `ContentLookupTool`
  (plugin id `content_lookup`, `node` module dependency). Both
  override `defaultConfiguration()` to return `enabled: TRUE`
  so they surface without admin configuration.
- Migrated eight prompt configurations from `mcp_server_test`
  to `mcp_server_examples/config/install/`. `multi_provider_prompt`
  was rewired from `test_static` / `test_query` to the real
  `static_list` / `entity_query` completion providers.
- Shipped `mcp_server.resource_plugins.yml` via
  `mcp_server_examples/config/install/` so the
  `ContentEntityResourceTemplate` plugin is enabled out of the
  box on fresh installs.
- Removed the now-redundant `config/install/` directory from
  `mcp_server_test` and dropped its `mcp_server_tool_bridge`
  dependency. The completion-provider schema file was kept
  because `TestStatic/TestQueryCompletionProvider` still exist.
- Added `drupal:node`, `jsonapi` and `serialization` modules
  to relevant dependency / `$modules` lists.
- Updated `McpServerFunctionalTest` to install
  `mcp_server_examples` and assert on the echo tool and the
  `entity_query` completion provider.
- Updated `McpServerExamplesFunctionalTest` to drop the manual
  resource_plugins config (now shipped), grant the required
  anonymous permissions, and assert prompts + tools appear.
- Refreshed `modules/mcp_server_examples/README.md` to cover
  the new tool plugins, the auto-enabled resource template,
  and the ship-on-install prompt configurations.

### Validation
- `vendor/bin/phpunit` across core, examples, tool bridge and
  OAuth suites: **19 tests / 260 assertions / 0 failures**.
- `vendor/bin/phpcs --standard=Drupal,DrupalPractice` on the
  module: clean.
- `vendor/bin/phpstan analyse`: exit 0; the one reported
  "unmatchedIdentifier" notice originates in
  `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`
  which this plan did not modify.
- `vendor/bin/drush php:eval` confirmed the tool plugin
  manager discovers both `echo` and `content_lookup` on the
  running site.

### Noteworthy Events
- During Task 3 the schema file at
  `tests/modules/mcp_server_test/config/schema/mcp_server_test.schema.yml`
  was initially removed along with `config/install/`. It
  defines the `mcp_server.completion_provider.test_static`
  and `mcp_server.completion_provider.test_query` schemas
  that the remaining `TestStaticCompletionProvider` and
  `TestQueryCompletionProvider` still depend on. The file
  was restored before the Phase 2 commit to keep those
  fixtures functional.
- The module was executed on the active development site
  where `mcp_server.resource_plugins` was already present in
  the active config (with `denied_entity_types: [node]`).
  Drupal's config install logic correctly skips the install
  file in that case — the ship-on-install path was validated
  by the functional test which runs against a clean DB.

### Necessary follow-ups
- None. The plan's Self Validation items 1–3 all pass; items
  4–7 (install + drush mcp:call) are covered by the functional
  tests which exercise the same endpoints against a clean
  site.
