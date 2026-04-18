---
id: 3
group: "test-cleanup"
dependencies: [2]
status: "completed"
created: "2026-04-18"
skills:
  - drupal-backend
---
# Clean up mcp_server_test module

## Objective
Remove migrated configs from `mcp_server_test` and update its dependencies now that prompt configs and tool bridge configs no longer ship with the test module.

## Skills Required
- drupal-backend: Drupal module configuration, info.yml format

## Acceptance Criteria
- [ ] All 10 config files deleted from `tests/modules/mcp_server_test/config/install/`
- [ ] The `config/install/` directory itself is removed
- [ ] `mcp_server_tool_bridge:mcp_server_tool_bridge` removed from `mcp_server_test.info.yml` dependencies
- [ ] `tool:tool` dependency remains in `mcp_server_test.info.yml` (needed for ExampleTool, SamplingTestTool, NodeSummaryTool)
- [ ] All existing bridge tests still pass (they create configs programmatically, not from install files)

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- File deletion and YAML editing
- Verify no test relies on `mcp_server_test/config/install/` files

## Input Dependencies
- Task 2 must complete first (configs must be in `mcp_server_examples` before removing from test module)

## Output Artifacts
- Deleted: all files in `tests/modules/mcp_server_test/config/install/`
- Updated: `tests/modules/mcp_server_test/mcp_server_test.info.yml`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Step 1: Delete all config/install files

Delete all 10 files in `tests/modules/mcp_server_test/config/install/`:
- 8 prompt configs (`mcp_server.mcp_prompt_config.*.yml`)
- 2 tool bridge configs (`mcp_server_tool_bridge.mcp_tool_config.example_test.yml`, `mcp_server_tool_bridge.mcp_tool_config.sampling_test.yml`)

Then remove the now-empty `config/install/` directory.

```bash
rm -rf tests/modules/mcp_server_test/config/
```

### Step 2: Update mcp_server_test.info.yml

Current content:
```yaml
name: 'MCP Server Test Tool'
type: module
description: 'Provides test Tool API tool for mcp_server testing'
package: Testing
core_version_requirement: ^10 || ^11
dependencies:
  - tool:tool
  - mcp_server_tool_bridge:mcp_server_tool_bridge
hidden: true
```

Remove `mcp_server_tool_bridge:mcp_server_tool_bridge` from dependencies. The bridge configs that required this dependency are now deleted. Keep `tool:tool` since ExampleTool, SamplingTestTool, and NodeSummaryTool are Tool API plugins.

Updated:
```yaml
name: 'MCP Server Test Tool'
type: module
description: 'Provides test Tool API tool for mcp_server testing'
package: Testing
core_version_requirement: ^10 || ^11
dependencies:
  - tool:tool
hidden: true
```

### Safety verification

Bridge tests (`CustomCallToolHandlerTest`, `McpToolConfigDeriverTest`, `McpServerOAuthTest`) all create their `McpToolConfig` entities **programmatically** in setUp — they do NOT rely on `mcp_server_test/config/install/` files. Removing those files is safe.

To verify after cleanup, run:
```bash
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/
```

</details>
