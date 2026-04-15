---
id: 4
group: "kernel-tests"
dependencies: []
status: "pending"
created: "2025-12-02"
skills:
  - phpunit
  - drupal-backend
---
# Add Cache Invalidation Kernel Test

## Objective
Create a new kernel test `CacheInvalidationTest` to verify that tool and prompt configuration changes properly invalidate caches, ensuring discovery methods return updated data.

## Skills Required
- PHPUnit kernel testing for Drupal
- Understanding of Drupal cache API and cache tags

## Acceptance Criteria
- [ ] New `CacheInvalidationTest.php` kernel test created
- [ ] Test verifies tool config save invalidates tool discovery cache
- [ ] Test verifies prompt config save invalidates prompt discovery cache
- [ ] Tests use `mcp_server:discovery` cache tag behavior
- [ ] Tests pass: `vendor/bin/phpunit --filter CacheInvalidationTest`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Create new file: `/var/www/html/web/modules/contrib/mcp_server/tests/src/Kernel/CacheInvalidationTest.php`
- Use `McpBridgeService` for discovery method testing
- Use Drupal's cache API to verify invalidation
- Follow existing kernel test patterns

## Input Dependencies
- `McpBridgeService` with discovery methods
- `McpToolConfig` and `McpPromptConfig` entities
- Drupal cache backend

## Output Artifacts
- New `CacheInvalidationTest.php` file
- All tests passing

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Test File Structure

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Entity\McpPromptConfig;

/**
 * Tests cache invalidation for MCP configurations.
 *
 * Verifies that saving tool and prompt configurations properly invalidates
 * discovery caches, ensuring the MCP server returns updated data.
 *
 * @group mcp_server
 */
final class CacheInvalidationTest extends KernelTestBase {

  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_test',
    'tool',
    'simple_oauth',
    'consumers',
    'file',
    'image',
    'options',
    'serialization',
  ];

  /**
   * The MCP bridge service.
   */
  private $bridgeService;

  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('oauth2_token');
    $this->installConfig(['simple_oauth', 'tool', 'mcp_server_test']);

    $this->bridgeService = $this->container->get('mcp_server.bridge');
  }

  /**
   * Tests that tool config save invalidates discovery cache.
   */
  public function testToolConfigSaveInvalidatesCache(): void {
    // Step 1: Prime the cache by calling discovery
    $initial_tools = $this->bridgeService->getEnabledTools();
    $initial_count = count($initial_tools);

    // Step 2: Create new tool config
    $tool = McpToolConfig::create([
      'id' => 'cache_test_tool',
      'mcp_tool_name' => 'Cache Test Tool',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ]);
    $tool->save();

    // Step 3: Verify cache is invalidated (discovery returns new data)
    // Note: May need to clear static caches in the service
    $updated_tools = $this->bridgeService->getEnabledTools();

    $this->assertArrayHasKey('cache_test_tool', $updated_tools,
        'Newly saved tool should appear in discovery after cache invalidation');
    $this->assertCount($initial_count + 1, $updated_tools);

    // Step 4: Delete and verify invalidation again
    $tool->delete();

    $after_delete_tools = $this->bridgeService->getEnabledTools();
    $this->assertArrayNotHasKey('cache_test_tool', $after_delete_tools,
        'Deleted tool should not appear after cache invalidation');
  }

  /**
   * Tests that prompt config save invalidates discovery cache.
   */
  public function testPromptConfigSaveInvalidatesCache(): void {
    // Step 1: Prime the cache
    $initial_prompts = $this->bridgeService->getEnabledPrompts();
    $initial_count = count($initial_prompts);

    // Step 2: Create new prompt config
    $prompt = McpPromptConfig::create([
      'id' => 'cache_test_prompt',
      'label' => 'Cache Test Prompt',
      'title' => 'Cache Test',
      'description' => 'Testing cache invalidation',
      'status' => TRUE,
      'arguments' => [],
      'messages' => [],
    ]);
    $prompt->save();

    // Step 3: Verify cache invalidation
    $updated_prompts = $this->bridgeService->getEnabledPrompts();

    $this->assertArrayHasKey('cache_test_prompt', $updated_prompts,
        'Newly saved prompt should appear after cache invalidation');

    // Step 4: Update and verify
    $prompt->set('description', 'Updated description');
    $prompt->save();

    $after_update = $this->bridgeService->getMcpPrompt('cache_test_prompt');
    $this->assertEquals('Updated description', $after_update['description'],
        'Updated prompt description should be returned after save');

    // Step 5: Delete and verify
    $prompt->delete();

    $after_delete_prompts = $this->bridgeService->getEnabledPrompts();
    $this->assertArrayNotHasKey('cache_test_prompt', $after_delete_prompts,
        'Deleted prompt should not appear after cache invalidation');
  }

  /**
   * Tests that status toggle properly invalidates cache.
   */
  public function testStatusToggleInvalidatesCache(): void {
    // Create enabled tool
    $tool = McpToolConfig::create([
      'id' => 'status_test_tool',
      'mcp_tool_name' => 'Status Test Tool',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ]);
    $tool->save();

    // Verify enabled
    $tools = $this->bridgeService->getEnabledTools();
    $this->assertArrayHasKey('status_test_tool', $tools);

    // Disable
    $tool->set('status', FALSE);
    $tool->save();

    // Verify not in enabled list
    $tools_after_disable = $this->bridgeService->getEnabledTools();
    $this->assertArrayNotHasKey('status_test_tool', $tools_after_disable,
        'Disabled tool should not appear in enabled tools list');

    // Re-enable
    $tool->set('status', TRUE);
    $tool->save();

    // Verify back in list
    $tools_after_enable = $this->bridgeService->getEnabledTools();
    $this->assertArrayHasKey('status_test_tool', $tools_after_enable,
        'Re-enabled tool should appear in enabled tools list');

    // Cleanup
    $tool->delete();
  }

}
```

### Notes

- The bridge service may use static caching - tests should account for this
- Cache tags (`mcp_server:discovery`) should be invalidated on entity save/delete
- If tests fail due to static caching, may need to reset container or use fresh service instance
- The existing `ResourceTemplateSystemTest` tests resource cache invalidation - follow similar patterns

</details>
