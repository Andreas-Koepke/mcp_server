---
id: 4
group: "plugin-wiring"
dependencies: [2]
status: "pending"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
---
# Create McpToolConfigDeriver and Clean Up Core Tool API References

## Objective
Implement the `McpToolConfigDeriver` that emits one ToolApi plugin derivative per enabled `McpToolConfig` entity, update `ToolApi` to use the deriver, and purge all residual Tool API / McpToolConfig references from `mcp_server` core (including `McpBridgeService` tool methods and `mcp_server.info.yml` dependencies).

## Skills Required
- drupal-backend: Plugin derivers, cache tags, config entity integration, Drupal DI
- php: PHP 8.3+ class authoring

## Acceptance Criteria
- [ ] `McpToolConfigDeriver` exists at `modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`
- [ ] `McpToolConfigDeriver` loads all enabled `McpToolConfig` entities and emits one derivative per entity
- [ ] Each derivative carries `mcp_tool_name`, `tool_id`, and `description` in its definition
- [ ] `ToolApi`'s `#[Tool]` attribute references the deriver: `deriver: McpToolConfigDeriver::class`
- [ ] `McpBridgeService` no longer references `McpToolConfig`, tool-related methods are removed (or the service itself is refactored to only handle prompts)
- [ ] `mcp_server.info.yml` no longer lists `tool:tool` or `simple_oauth:simple_oauth` / `simple_oauth_21:simple_oauth_21` as dependencies (they move to bridge / phase 4)
- [ ] `grep -rE "drupal/tool|use Drupal\\\\tool" src/` (from mcp_server root) returns empty
- [ ] `grep -r "McpToolConfig" src/` (from mcp_server root, excluding `modules/`) returns empty
- [ ] Cache invalidation works: `McpToolConfig::postSave()` / `::postDelete()` invalidate tags that cause `ToolPluginManager::getDefinitions()` to refresh

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- The deriver must implement `DeriverInterface` (or extend `DeriverBase`)
- Each emitted plugin ID format: the deriver key is the entity ID (e.g., entity ID `test` → derivative `tool_api:test` where `tool_api` is the base plugin ID)
- The deriver must attach `config:mcp_tool_config_list` list cache tag to definitions for proper invalidation
- `ToolApi`'s `#[Tool]` attribute needs a `deriver` parameter pointing to the deriver class
- `ToolApi::getTools()` should be updated to work in the context of a single derivative (it receives the derivative-specific configuration with `tool_id`, `mcp_tool_name`, `description`)
- `McpBridgeService`: Remove all tool-related methods (`getEnabledTools`, `getMcpTool`, `executeMcpTool`, `isToolEnabled`, `getToolId`, `buildToolMetadata`, `loadToolConfigByMcpName`, `executeToolById`, `validateToolScopes`). Keep prompt methods. Remove `OAuthScopeValidator` and `McpToolConfig` imports. If the service becomes prompt-only, consider renaming, but do NOT rename in this task — just strip tool code.

## Input Dependencies
- Task 2: Relocated `ToolApi` and `McpToolConfig` classes in bridge module

## Output Artifacts
- `McpToolConfigDeriver` class
- Updated `ToolApi` plugin with deriver reference
- Cleaned `McpBridgeService` (prompt-only)
- Cleaned `mcp_server.info.yml`

## Implementation Notes
<details>

### Step-by-step

#### 1. Create McpToolConfigDeriver

File: `modules/mcp_server_tool_bridge/src/Plugin/Derivative/McpToolConfigDeriver.php`

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_bridge\Plugin\Derivative;

use Drupal\Component\Plugin\Derivative\DeriverBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\Discovery\ContainerDeriverInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class McpToolConfigDeriver extends DeriverBase implements ContainerDeriverInterface {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public static function create(ContainerInterface $container, $base_plugin_id): static {
    return new static(
      $container->get('entity_type.manager'),
    );
  }

  public function getDerivativeDefinitions($base_plugin_definition): array {
    $this->derivatives = [];

    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    $configs = $storage->loadMultiple();

    foreach ($configs as $config) {
      if (!$config->status()) {
        continue;
      }

      $id = $config->id();
      $this->derivatives[$id] = [
        'mcp_tool_name' => $config->label(),
        'tool_id' => $config->getToolId(),
        'description' => $config->getDescription(),
      ] + $base_plugin_definition;
    }

    return $this->derivatives;
  }

}
```

#### 2. Update ToolApi's #[Tool] attribute

In `modules/mcp_server_tool_bridge/src/Plugin/Tool/ToolApi.php`, add the deriver to the `#[Tool]` attribute:

```php
#[Tool(
  id: 'tool_api',
  label: new TranslatableMarkup('Tool API'),
  description: new TranslatableMarkup('Provides Tool API tools through the MCP protocol.'),
  module_dependencies: ['tool'],
  deriver: McpToolConfigDeriver::class,
)]
```

Add `use Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver;` import.

Then update `getTools()` and `executeTool()` to work as a derivative:
- `getTools()` should return a single tool based on `$this->getDerivativeId()` and `$this->pluginDefinition` (which carries `tool_id`, `mcp_tool_name`, `description`)
- The deriver provides the mapping, so `getTools()` looks up the single Tool API tool by `tool_id` from the definition

#### 3. Clean up McpBridgeService

In `src/McpBridgeService.php`:
- **Remove** all tool-related methods: `getEnabledTools()`, `getMcpTool()`, `executeMcpTool()`, `isToolEnabled()`, `getToolId()`, `buildToolMetadata()`, `loadToolConfigByMcpName()`, `executeToolById()`, `validateToolScopes()`
- **Remove** imports: `McpToolConfig`, `AuthenticationRequiredException`, `InsufficientScopeException`, `OAuthScopeValidator`, `ToolPluginInterface`, `ToolPluginManager`, `ClientGateway`
- **Remove** constructor parameters: `$toolPluginManager`, `$scopeValidator`
- **Keep**: `getEnabledPrompts()`, `getMcpPrompt()`, and prompt-related imports
- Update the class docblock to reflect prompt-only scope
- Also update the service definition in `mcp_server.services.yml` to remove the tool-related constructor arguments

#### 4. Update mcp_server.info.yml

Remove `tool:tool`, `simple_oauth:simple_oauth`, `simple_oauth_21:simple_oauth_21` from dependencies. The file should only have:
```yaml
dependencies:
  - drupal:jsonapi
```

(Or whatever other non-tool/non-oauth dependencies remain.)

#### 5. Update mcp_server.services.yml

Find the `McpBridgeService` service definition and remove tool-related argument injections (`plugin.manager.mcp_server.tool`, `mcp_server.oauth_scope_validator`). Keep `entity_type.manager`, `logger.channel.mcp_server`, `current_user`.

#### 6. Verify namespace hygiene

Run from `web/modules/contrib/mcp_server/`:
- `grep -rE "drupal/tool|use Drupal\\\\tool" src/` → must be empty
- `grep -r "McpToolConfig" src/` → must be empty (only in `modules/` subdirectory)
- `grep -r "ToolAutocompleteController" src/` → must be empty

</details>
