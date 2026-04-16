<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;

/**
 * Tests McpToolConfig entity CRUD and preSave validation.
 *
 * @group mcp_server_tool_bridge
 */
final class McpToolConfigTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'tool',
    'user',
    'system',
  ];

  /**
   * Tests entity behavior relevant to the bridge.
   */
  public function testConfigEntity(): void {
    $this->assertLabelReturnsMcpToolName();
    $this->assertToolIdRequired();
  }

  /**
   * Label delegates to the mcp_tool_name field.
   */
  private function assertLabelReturnsMcpToolName(): void {
    $config = McpToolConfig::create([
      'id' => 'label_check',
      'mcp_tool_name' => 'Custom Tool Name',
      'tool_id' => 'tool_api:module___tool',
      'status' => TRUE,
    ]);

    $this->assertSame('Custom Tool Name', (string) $config->label());
    $this->assertSame('tool_api:module___tool', $config->getToolId());
  }

  /**
   * Missing tool_id is rejected so empty configs never reach storage.
   */
  private function assertToolIdRequired(): void {
    $config = McpToolConfig::create([
      'id' => 'invalid_tool',
      'mcp_tool_name' => 'Invalid',
      'status' => TRUE,
    ]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The tool_id field is required.');
    $config->save();
  }

}
