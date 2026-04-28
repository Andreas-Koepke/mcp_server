<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_tool_bridge\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_tool_bridge\Entity\McpToolConfig;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests McpToolConfig entity CRUD and preSave validation.
 *
 * @group mcp_server_tool_bridge
 */
#[RunTestsInSeparateProcesses]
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
    $this->assertLabelReturnsId();
    $this->assertToolIdRequired();
  }

  /**
   * Label delegates to the id field.
   */
  private function assertLabelReturnsId(): void {
    $config = McpToolConfig::create([
      'id' => 'label_check',
      'tool_id' => 'tool_api:module___tool',
      'status' => TRUE,
    ]);

    $this->assertSame('label_check', (string) $config->label());
    $this->assertSame('tool_api:module___tool', $config->getToolId());
  }

  /**
   * Missing tool_id is rejected so empty configs never reach storage.
   */
  private function assertToolIdRequired(): void {
    $config = McpToolConfig::create([
      'id' => 'invalid_tool',
      'status' => TRUE,
    ]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The tool_id field is required.');
    $config->save();
  }

}
