---
id: 5
group: "testing"
dependencies: [2, 3, 4]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - unit-testing
---
# Relocate and Adapt Tests for Bridge Module

## Objective
Move tool-bridge-related tests from `mcp_server/tests/` into `modules/mcp_server_tool_bridge/tests/`, adapt them to the new namespaces and stripped OAuth fields, and ensure both the bridge and core test suites pass.

## Skills Required
- drupal-backend: Drupal test infrastructure (KernelTestBase, BrowserTestBase)
- unit-testing: PHPUnit, test module configuration, assertion design

## Acceptance Criteria
- [ ] `McpToolConfigTest` moved/adapted to `modules/mcp_server_tool_bridge/tests/src/Kernel/McpToolConfigTest.php` and passes
- [ ] `McpBridgeServiceTest` adapted: tool-related test methods removed or rewritten for the bridge; prompt-related methods stay in core tests
- [ ] Any test that asserts on `authentication_mode` or `scopes` is removed or rewritten to not reference those fields
- [ ] Test modules (`mcp_server_test`) are either shared or a bridge-specific test module is created if needed
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/` passes
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes (core tests work without `tool` module)
- [ ] One kernel test verifies the deriver: save a `McpToolConfig`, assert `ToolPluginManager::getDefinitions()` contains a `tool_api:{entity_id}` entry
- [ ] Respect AGENTS.md: only ONE Functional test class per module with ONE test method

Use your internal Todo tool to track these and keep on track.

## Technical Requirements

### Meaningful Test Strategy Guidelines

Your critical mantra for test generation is: "write a few tests, mostly integration".

**When TO Write Tests:**
- Custom business logic: the deriver emitting correct plugin IDs per McpToolConfig
- Critical path: McpToolConfig entity CRUD without OAuth fields
- Integration: deriver + ToolPluginManager interaction

**When NOT to Write Tests:**
- Framework config entity storage (tested upstream)
- Standard Drupal form rendering (tested upstream)
- Simple getter methods on the entity

### Specific Test Plan

1. **McpToolConfigTest (Kernel)**: Test entity creation, preSave validation (empty tool_id throws), config_export shape (only 5 keys). Remove all OAuth-related assertions.

2. **McpToolConfigDeriverTest (Kernel)**: Create a McpToolConfig entity, assert the deriver produces a derivative. Disable the entity, assert derivative disappears. Test cache tag invalidation by saving entity and verifying plugin manager definitions update.

3. **McpBridgeServiceTest adaptation**: Split — move tool-related test methods into a bridge kernel test. Keep prompt methods in core. If `McpBridgeServiceTest` tested tool execution, those assertions move to a bridge test (or are removed if they were testing the bridge service's tool methods which no longer exist).

4. **Core test cleanup**: `ToolAuthorizationMetadataTest` and `OAuthScopeIntegrationTest` — these test OAuth-tool integration. If they reference `McpToolConfig` OAuth fields, they should be removed from this phase (they'll be recreated in phase 4 for third-party settings). If they test general OAuth, they stay in core.

## Input Dependencies
- Tasks 2, 3, 4: All class relocations, route migrations, and deriver must be complete

## Output Artifacts
- `modules/mcp_server_tool_bridge/tests/src/Kernel/McpToolConfigTest.php`
- `modules/mcp_server_tool_bridge/tests/src/Kernel/McpToolConfigDeriverTest.php` (or combined)
- Updated core tests (tool references removed)
- Green test suites for both modules

## Implementation Notes
<details>

### Key Considerations

#### Test module reuse
The existing `tests/modules/mcp_server_test/` module provides test tools (ExampleTool, NodeSummaryTool, SamplingTestTool). The bridge tests need Tool API tools to test against. Options:
- **Option A**: Create `modules/mcp_server_tool_bridge/tests/modules/mcp_server_tool_bridge_test/` with its own test tools
- **Option B**: Reference the existing `mcp_server_test` module from bridge tests (it's in the parent module's test path)

Option A is preferred for module independence, but Option B is acceptable during incubation.

#### Kernel test base setup
Bridge kernel tests must:
- Enable modules: `mcp_server`, `mcp_server_tool_bridge`, `tool`, and the test module
- Install config: `mcp_server.settings` (if needed)
- The entity storage is available once `mcp_server_tool_bridge` is enabled

#### McpToolConfigTest migration
Current test likely asserts on all fields including OAuth. Strip:
- Any `setAuthenticationMode()` / `getAuthenticationMode()` calls
- Any `setScopes()` / `getScopes()` / `getScopeNames()` calls
- Any assertions on `authentication_mode` or `scopes` in exported config

#### ToolAuthorizationMetadataTest and OAuthScopeIntegrationTest
These test OAuth integration with tools. Since OAuth fields are removed from the entity in this phase:
- If they test McpToolConfig's OAuth fields → **remove them** (phase 4 re-adds)
- If they test general OAuth scope validation independent of McpToolConfig → keep in core

#### Deriver test

```php
// In McpToolConfigDeriverTest::testDeriverEmitsPluginPerConfig()
$config = McpToolConfig::create([
  'id' => 'test_tool',
  'mcp_tool_name' => 'test_tool',
  'tool_id' => 'some_plugin:some_tool',
  'status' => TRUE,
]);
$config->save();

$definitions = \Drupal::service('plugin.manager.mcp_server.tool')->getDefinitions();
$this->assertArrayHasKey('tool_api:test_tool', $definitions);
```

#### Running tests
```bash
cd /var/www/html
vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/
vendor/bin/phpunit web/modules/contrib/mcp_server/tests/
```

</details>
