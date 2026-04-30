<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ToolApi derivative registration via McpToolConfig entities.
 *
 * Verifies that the derivative typed ToolDefinition carries the expected
 * fields hydrated from the McpToolConfig entity and the Tool API schema.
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
   * Tests derivative shape and typed-definition hydration from McpToolConfig.
   */
  public function testToolApiRegistration(): void {
    $this->assertDerivativeDefinitionShape();
    $this->assertDerivativeDefinitionIsTyped();
  }

  /**
   * The derivative definition is typed and carries the expected fields.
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
    $this->assertInstanceOf(ToolDefinition::class, $def);
    $this->assertSame('my_tool', $def->mcpToolConfigId);
    $this->assertNotEmpty($def->inputSchema);
    $this->assertArrayHasKey('properties', $def->inputSchema);
    $this->assertArrayHasKey('message', $def->inputSchema['properties']);
  }

  /**
   * The typed definition exposes toolId and mcpToolConfigId for the derivative.
   */
  private function assertDerivativeDefinitionIsTyped(): void {
    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $manager->clearCachedDefinitions();
    $definitions = $manager->getDefinitions();

    $this->assertArrayHasKey('tool_api.my_tool', $definitions);
    $def = $definitions['tool_api.my_tool'];
    $this->assertInstanceOf(ToolDefinition::class, $def);
    $this->assertSame('mcp_server_test:example', $def->toolId);
    $this->assertSame('my_tool', $def->mcpToolConfigId);
  }

}
