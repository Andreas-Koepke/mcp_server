<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ToolApi derivative registration via McpToolConfig entities.
 *
 * Verifies that the derivative definition carries the expected keys and that
 * the ToolRegistration produced by ToolApi::getRegistration() is correctly
 * hydrated from the McpToolConfig entity and the Tool API schema.
 *
 * @group mcp_server_tool_bridge
 */
#[RunTestsInSeparateProcesses]
final class ToolApiRegistrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_test',
    'tool',
    'user',
    'system',
  ];

  /**
   * Tests derivative shape and ToolRegistration hydration from McpToolConfig.
   */
  public function testToolApiRegistration(): void {
    $this->assertDerivativeDefinitionShape();
    $this->assertRegistrationIsHydrated();
  }

  /**
   * The derivative definition carries mcp_tool_config_id and inputSchema.
   */
  private function assertDerivativeDefinitionShape(): void {
    McpToolConfig::create([
      'id' => 'my_tool',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ])->save();

    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $this->assertArrayHasKey('tool_api.my_tool', $definitions);
    $def = $definitions['tool_api.my_tool'];

    $this->assertSame('my_tool', $def['mcp_tool_config_id']);
    $this->assertNotEmpty($def['inputSchema']);
    // ExampleTool defines message (required), prefix, and count.
    $this->assertArrayHasKey('properties', $def['inputSchema']);
    $this->assertArrayHasKey('message', $def['inputSchema']['properties']);
    $this->assertArrayHasKey('readOnly', $def);
    $this->assertArrayHasKey('destructive', $def);
  }

  /**
   * ToolRegistration has correct mcpName, pluginId, and configEntity.
   */
  private function assertRegistrationIsHydrated(): void {
    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $registrations = iterator_to_array($manager->getRegistrations(), FALSE);

    $found = NULL;
    foreach ($registrations as $reg) {
      if ($reg->mcpName === 'tool_api.my_tool') {
        $found = $reg;
        break;
      }
    }

    $this->assertInstanceOf(ToolRegistration::class, $found,
      'tool_api.my_tool registration must be yielded.');
    $this->assertSame('tool_api', $found->pluginId);
    $this->assertNotEmpty($found->inputSchema);
    $this->assertInstanceOf(McpToolConfig::class, $found->configEntity);
    $this->assertSame('my_tool', $found->configEntity->id());
  }

}
