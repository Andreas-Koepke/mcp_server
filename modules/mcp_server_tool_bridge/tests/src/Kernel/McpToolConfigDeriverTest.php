<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;

/**
 * Tests that McpToolConfigDeriver emits ToolApi derivatives per config entity.
 *
 * @group mcp_server_tool_bridge
 */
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
      'mcp_tool_name' => 'Derive Me',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ])->save();

    $this->toolPluginManager->clearCachedDefinitions();
    $definitions = $this->toolPluginManager->getDefinitions();

    $this->assertArrayHasKey('tool_api.derive_me', $definitions);
    $this->assertSame(
      'tool_api:mcp_server_test___example',
      $definitions['tool_api.derive_me']['tool_id'] ?? NULL,
    );
  }

  /**
   * A disabled McpToolConfig produces no derivative.
   */
  private function assertDisabledConfigHasNoDerivative(): void {
    $config = McpToolConfig::create([
      'id' => 'dormant',
      'mcp_tool_name' => 'Dormant',
      'tool_id' => 'tool_api:mcp_server_test___example',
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
