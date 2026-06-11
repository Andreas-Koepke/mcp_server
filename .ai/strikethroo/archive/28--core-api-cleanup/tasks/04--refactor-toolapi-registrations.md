---
id: 4
group: "tool-contract"
dependencies: [2]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Refactor ToolApi Plugin for Multi-Tool Registrations

## Objective
Update the `ToolApi` plugin to implement `getRegistrations()`, reading `McpToolConfig` entities directly via `EntityTypeManagerInterface` instead of relying on `McpBridgeService`. Update `executeTool()` to accept and use the `ToolRegistration` parameter for routing calls.

## Skills Required
- drupal-backend: Config entity loading, Tool API integration, plugin system

## Acceptance Criteria
- [ ] `ToolApi` injects `EntityTypeManagerInterface` (via container factory)
- [ ] `ToolApi::getRegistrations()` loads enabled `McpToolConfig` entities directly, returns one `ToolRegistration` per entity
- [ ] Each `ToolRegistration` carries the `McpToolConfig` entity as `configEntity` and uses the entity ID as `mcpName`
- [ ] `ToolApi::executeTool()` accepts `?ToolRegistration $registration` and uses it to resolve the Tool API tool ID from the config entity
- [ ] `ToolApi` no longer references `McpBridgeService` in any way
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice` passes
- [ ] `vendor/bin/phpstan analyse` passes for modified files

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- `Drupal\Core\Entity\EntityTypeManagerInterface` for loading `McpToolConfig` entities
- `Drupal\mcp_server\Plugin\ToolRegistration` DTO (from task 2)
- `Drupal\mcp_server\Entity\McpToolConfig` entity class
- The existing Tool API integration (`drupal/tool` module) for schema conversion and execution

## Input Dependencies
- Task 2: `ToolRegistration` DTO and updated `ToolPluginInterface` with `getRegistrations()` signature

## Output Artifacts
- `src/Plugin/Tool/ToolApi.php` (modified)

Consumed by task 6 (factory refactor relies on ToolApi returning registrations) and task 8 (tests).

## Implementation Notes

<details>

### ToolApi Changes

The current `ToolApi` already discovers Tool API tools via `getTools()`. The key changes:

1. **Inject `EntityTypeManagerInterface`**: Add to the `create()` factory method. Load `McpToolConfig` storage.

2. **Implement `getRegistrations()`**:
```php
public function getRegistrations(): iterable {
  $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
  $configs = $storage->loadByProperties(['status' => TRUE]);
  foreach ($configs as $config) {
    // $config is McpToolConfig, which maps an MCP name to a Tool API tool.
    $tool_id = $config->getToolId(); // or however the entity stores it
    // Resolve the Tool API tool definition for schema info.
    // Use existing schema conversion logic.
    yield new ToolRegistration(
      mcpName: $config->id(),
      description: $config->getDescription() ?? '',
      inputSchema: $this->getSchemaForTool($config),
      pluginId: $this->getPluginId(),
      configEntity: $config,
    );
  }
}
```

3. **Update `executeTool()`**: The first parameter becomes `?ToolRegistration $registration`. When non-null, extract the Tool API tool ID from `$registration->configEntity` (the `McpToolConfig` entity) instead of looking it up through the bridge.

4. **Remove any `McpBridgeService` references**: The current ToolApi may not directly reference the bridge (the bridge calls ToolApi, not the other way around), but verify and remove any if found.

5. **Preserve existing logic**: The schema conversion methods (`convertToMcpSchema`, `convertInputDefinitionToSchema`), entity handling (`downcastEntityValues`, `createHandleTokenForEntity`, `replaceHandleTokenWithValue`), and Tool API execution flow should remain intact. Only the discovery path changes.

6. **Read the current `ToolApi.php` carefully**: Understand how `getTools()` currently works. The `getRegistrations()` method may need to call into Tool API's ToolManager to resolve definitions and build schemas. The current `getTools()` likely already does this — reuse that logic.

</details>
