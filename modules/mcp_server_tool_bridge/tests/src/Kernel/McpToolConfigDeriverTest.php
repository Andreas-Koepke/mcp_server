<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that McpToolConfigDeriver emits ToolApi derivatives per config entity.
 *
 * @group mcp_server_tool_bridge
 */
#[RunTestsInSeparateProcesses]
final class McpToolConfigDeriverTest extends KernelTestBase {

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
   * The tool plugin manager under test.
   */
  private ToolPluginManager $toolPluginManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    /** @var \Drupal\mcp_server\Plugin\ToolPluginManager $manager */
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $this->toolPluginManager = $manager;
  }

  /**
   * Exercises derivative emission, status toggling, and cache invalidation.
   */
  public function testDerivatives(): void {
    $this->assertDerivativeEmittedForEnabledConfig();
    $this->assertDisabledConfigHasNoDerivative();
    $this->assertConfigDeletionRemovesDerivative();
  }

  /**
   * An enabled McpToolConfig yields a tool_api.<id> derivative definition.
   */
  private function assertDerivativeEmittedForEnabledConfig(): void {
    McpToolConfig::create([
      'id' => 'derive_me',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ])->save();

    $this->toolPluginManager->clearCachedDefinitions();
    $definitions = $this->toolPluginManager->getDefinitions();

    $this->assertArrayHasKey('tool_api.derive_me', $definitions);
    $def = $definitions['tool_api.derive_me'];
    $this->assertInstanceOf(ToolDefinition::class, $def);
    $this->assertSame('mcp_server_test:example', $def->toolId);
    $this->assertSame('derive_me', $def->mcpToolConfigId);
    $this->assertNotEmpty($def->inputSchema);
    $this->assertFalse($def->readOnly);
    $this->assertIsBool($def->destructive);
  }

  /**
   * A disabled McpToolConfig produces no derivative.
   */
  private function assertDisabledConfigHasNoDerivative(): void {
    $config = McpToolConfig::create([
      'id' => 'dormant',
      'tool_id' => 'mcp_server_test:example',
      'status' => FALSE,
    ]);
    $config->save();

    $this->toolPluginManager->clearCachedDefinitions();
    $definitions = $this->toolPluginManager->getDefinitions();

    $this->assertArrayNotHasKey('tool_api.dormant', $definitions);
  }

  /**
   * Deleting a config entity causes its derivative to disappear.
   */
  private function assertConfigDeletionRemovesDerivative(): void {
    $config = McpToolConfig::load('derive_me');
    $this->assertInstanceOf(McpToolConfig::class, $config);

    $config->delete();

    $this->toolPluginManager->clearCachedDefinitions();
    $definitions = $this->toolPluginManager->getDefinitions();

    $this->assertArrayNotHasKey('tool_api.derive_me', $definitions);
  }

}
