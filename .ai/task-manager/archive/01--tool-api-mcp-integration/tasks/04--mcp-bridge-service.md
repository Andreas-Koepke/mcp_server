---
id: 4
group: "integration"
dependencies: [2, 3]
status: "pending"
created: "2025-11-09"
skills:
  - "drupal-backend"
---
# Implement MCP Tool API Bridge Service

## Objective
Create the bridge service that loads configuration entities and dynamically registers Tool API tools as MCP tools

## Skills Required
- drupal-backend: Service development, entity loading, MCP attribute usage, dynamic method registration

## Acceptance Criteria
- [ ] McpToolApiBridge service class created
- [ ] Service registered with `mcp.tool` tag in mcp_server.services.yml
- [ ] Injects configuration entity storage and ToolApiDiscovery service
- [ ] Loads all enabled mcp_tool_config entities
- [ ] Dynamically creates methods with #[McpTool] attributes for each config
- [ ] Routes MCP tool calls to Tool API execution via ToolApiDiscovery
- [ ] Handles parameter validation and type conversion
- [ ] Error handling converts Tool API exceptions to MCP format
- [ ] Follows mcp_server coding patterns

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Class: `Drupal\mcp_server\McpToolApiBridge`
- Location: src/McpToolApiBridge.php
- Inject:
  - Entity type manager (to load mcp_tool_config entities)
  - mcp_server.tool_api_discovery service
  - Logger
- Tagged with: `mcp.tool`
- Dynamic method creation: Use __call() magic method or explicit methods with attributes
- Schema conversion: Leverage ToolApiDiscovery::convertToMcpSchema()
- Tool execution: Delegate to ToolApiDiscovery::executeTool()

## Input Dependencies
- Task 2: mcp_tool_config entity must exist to load configurations
- Task 3: ToolApiDiscovery service must exist to discover and execute tools

## Output Artifacts
- src/McpToolApiBridge.php - Bridge service class
- Service registered and discoverable by MCP Server
- Tool API tools exposed as MCP tools to AI assistants

## Implementation Notes
<details>
<summary>Detailed Steps</summary>

### Step 1: Create Bridge Service Class

Create `src/McpToolApiBridge.php`:

```php
<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Mcp\Capability\Attribute\McpTool;

/**
 * Bridge service that exposes Tool API tools as MCP tools.
 */
final class McpToolApiBridge {

  /**
   * Constructs an McpToolApiBridge service.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ToolApiDiscovery $toolApiDiscovery,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * Magic method to handle dynamic MCP tool calls.
   *
   * This allows the bridge to expose any configured Tool API tool
   * without pre-defining methods.
   *
   * @param string $method
   *   The method name (tool ID with underscores).
   * @param array $arguments
   *   The method arguments.
   *
   * @return mixed
   *   Tool execution result.
   */
  public function __call(string $method, array $arguments): mixed {
    // Convert method name back to tool ID
    $toolId = str_replace('_', ':', $method);

    // Load configuration
    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    $configs = $storage->loadByProperties(['tool_id' => $toolId]);

    if (empty($configs)) {
      throw new \\RuntimeException("Tool configuration not found: {$toolId}");
    }

    $config = reset($configs);
    if (!$config->status()) {
      throw new \\RuntimeException("Tool is disabled: {$toolId}");
    }

    // Execute via Tool API
    $parameters = $arguments[0] ?? [];
    try {
      return $this->toolApiDiscovery->executeTool($toolId, $parameters);
    }
    catch (\\Exception $e) {
      $this->logger->error('MCP tool execution failed: @message', [
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Gets all configured MCP tools.
   *
   * This method is used by the MCP Server to discover available tools.
   *
   * @return array<string, array>
   *   Array of tool definitions for MCP.
   */
  public function getConfiguredTools(): array {
    $tools = [];

    $storage = $this->entityTypeManager->getStorage('mcp_tool_config');
    $configs = $storage->loadByProperties(['status' => TRUE]);

    foreach ($configs as $config) {
      $toolId = $config->getToolId();
      $toolDefinition = $this->toolApiDiscovery->getToolDefinition($toolId);

      if ($toolDefinition) {
        $tools[$toolId] = [
          'name' => $config->getMcpName(),
          'description' => $config->getDescription() ?? $toolDefinition['description'] ?? '',
          'inputSchema' => $this->toolApiDiscovery->convertToMcpSchema($toolDefinition),
        ];
      }
    }

    return $tools;
  }

}
```

### Step 2: Register Service with MCP Tag

Add to `mcp_server.services.yml`:
```yaml
  mcp_server.tool_api_bridge:
    class: Drupal\mcp_server\McpToolApiBridge
    arguments:
      - '@entity_type.manager'
      - '@mcp_server.tool_api_discovery'
      - '@logger.channel.mcp_server'
    tags:
      - { name: mcp.tool }
```

### Step 3: Integrate with MCP Server Discovery

The service tagged with `mcp.tool` will be discovered by `McpServerServiceProvider`. You may need to update the service provider to handle dynamic tool discovery from the bridge service.

Options:
1. Add methods to the bridge class with `#[McpTool]` attributes (static, requires code generation)
2. Use `__call()` magic method (dynamic, more flexible)
3. Implement a discovery callback that MCP Server calls

Review how McpServerServiceProvider collects MCP tools and ensure it can discover tools from the bridge.

### Step 4: Handle Schema Conversion

Ensure ToolApiDiscovery properly converts Tool API schemas:
- Map all ContextDefinition types to MCP JSON Schema types
- Handle required vs optional parameters
- Support default values
- Validate parameter types

### Step 5: Test Integration

Create a test mcp_tool_config entity:
```bash
cd /var/www/html && vendor/bin/drush config:set mcp_server.mcp_tool_config.test_tool tool_id "test:tool" -y
cd /var/www/html && vendor/bin/drush config:set mcp_server.mcp_tool_config.test_tool status true -y
cd /var/www/html && vendor/bin/drush cache:rebuild
```

Test tool discovery via MCP Inspector or Drush eval.

**Important**: The dynamic method registration approach may need refinement based on how the MCP SDK expects tools to be registered. Review existing MCP tool implementations in the codebase for patterns.
</details>
