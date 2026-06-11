---
id: 3
group: "call-site-rewrite"
dependencies: [1, 2]
status: "completed"
created: 2026-04-19
skills:
  - php
  - drupal-backend
---
# Rewrite `mcp/sdk` call sites in `mcp_server_tool_bridge`

## Objective

Bring every `mcp/sdk` consumer under `web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/` onto the 0.4 surface using the migration map from task 1 and the rewritten core contracts from task 2.

## Skills Required

- `php` — direct symbol moves and signature updates.
- `drupal-backend` — `ToolApi` is a Drupal plugin that uses the `drupal/tool` bridge and implements `ToolPluginInterface` from core `mcp_server`; the sub-module also owns the kernel test fixture that exercises `CustomCallToolHandler`.

## Acceptance Criteria

- [ ] `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php` uses 0.4 SDK types and implements the rewritten `ToolPluginInterface` / `ClientGatewayAwareInterface` contracts from task 2.
- [ ] `modules/mcp_server_tool_bridge/tests/src/Kernel/CustomCallToolHandlerTest.php` imports the 0.4 SDK classes it exercises and asserts against the 0.4 DTO shapes.
- [ ] The sub-module's kernel tests pass when run via `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/` from `/var/www/html`.
- [ ] `phpstan` and `phpcs` pass for `modules/mcp_server_tool_bridge/` with no new suppressions.
- [ ] No other file in the sub-module imports `Mcp\...`. Confirm with Grep after the rewrite.

## Technical Requirements

- Follow the rewritten `ToolPluginInterface` / `ClientGatewayAwareInterface` signatures from task 2 exactly. If a downstream signature here cannot match the new upstream contract, the fix is upstream (task 2), not a shim here.
- Preserve the bridge's existing role: translating `drupal/tool` `ToolApi` descriptions into `#[Tool]` plugin output. Do not refactor the bridge's responsibilities.
- The kernel test must continue to exercise the custom dispatch path (`CustomCallToolHandler`), not the SDK dispatcher.

## Input Dependencies

- Task 1: `migration-map.md` and resolved 0.4 SDK in `vendor/`.
- Task 2: rewritten `ToolPluginInterface`, `ClientGatewayAwareInterface`, and `CustomCallToolHandler` contracts.

## Output Artifacts

- Rewritten `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`.
- Rewritten `modules/mcp_server_tool_bridge/tests/src/Kernel/CustomCallToolHandlerTest.php`.

## Implementation Notes

<details>
<summary>Expand for detailed guidance</summary>

### Files in scope

1. `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`
2. `modules/mcp_server_tool_bridge/tests/src/Kernel/CustomCallToolHandlerTest.php`

### Validation within this task

From `/var/www/html`:
- `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/`
- `vendor/bin/phpstan analyse web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/`
- `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/`

### Grep check before declaring done

```
rg -n '^use Mcp\\' web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge
```

Every remaining match must resolve to a 0.4 symbol per the migration map.

### What to avoid

- Do not touch `modules/mcp_server_examples/` (that is task 4) or core `src/` (that was task 2).
- Do not change the sub-module's `.info.yml` dependencies or service definitions unless 0.4 genuinely requires a new Drupal-level wiring change; this would be surprising and should be flagged in the migration map.

</details>
