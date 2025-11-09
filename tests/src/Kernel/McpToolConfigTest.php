<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;

/**
 * Tests the McpToolConfig entity CRUD operations.
 *
 * @group mcp_server
 */
final class McpToolConfigTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['tool', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['tool', 'mcp_server']);
  }

  /**
   * Tests full entity lifecycle: create, load, update, delete.
   */
  public function testEntityCrudOperations(): void {
    // Test creation.
    $config = McpToolConfig::create([
      'id' => 'test_tool',
      'label' => 'Test Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'custom_example',
      'description' => 'Custom description for testing',
      'status' => TRUE,
    ]);

    $config->save();

    // Verify entity was created.
    $this->assertNotEmpty($config->id());
    $this->assertEquals('test_tool', $config->id());
    $this->assertEquals('Test Tool', $config->label());
    $this->assertEquals('mcp_server_test:example', $config->getToolId());
    $this->assertEquals('custom_example', $config->getMcpName());
    $this->assertEquals('Custom description for testing', $config->getDescription());
    $this->assertTrue($config->status());

    // Test loading.
    $loaded_config = McpToolConfig::load('test_tool');
    $this->assertInstanceOf(McpToolConfig::class, $loaded_config);
    $this->assertEquals('test_tool', $loaded_config->id());
    $this->assertEquals('mcp_server_test:example', $loaded_config->getToolId());

    // Test update.
    $loaded_config->set('description', 'Updated description');
    $loaded_config->save();

    $reloaded_config = McpToolConfig::load('test_tool');
    $this->assertEquals('Updated description', $reloaded_config->getDescription());

    // Test status field (enable/disable).
    $reloaded_config->setStatus(FALSE);
    $reloaded_config->save();
    $disabled_config = McpToolConfig::load('test_tool');
    $this->assertFalse($disabled_config->status());

    // Test deletion.
    $reloaded_config->delete();
    $deleted_config = McpToolConfig::load('test_tool');
    $this->assertNull($deleted_config);
  }

  /**
   * Tests getMcpName() fallback behavior.
   */
  public function testMcpNameFallback(): void {
    // Without custom mcp_name, should return tool_id.
    $config = McpToolConfig::create([
      'id' => 'fallback_test',
      'label' => 'Fallback Test',
      'tool_id' => 'module:tool_name',
      'status' => TRUE,
    ]);

    $this->assertEquals('module:tool_name', $config->getMcpName());

    // With custom mcp_name, should return that.
    $config->set('mcp_name', 'custom_name');
    $this->assertEquals('custom_name', $config->getMcpName());
  }

  /**
   * Tests validation that tool_id is required.
   */
  public function testToolIdRequired(): void {
    $config = McpToolConfig::create([
      'id' => 'invalid_test',
      'label' => 'Invalid Test',
      'status' => TRUE,
    ]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('The tool_id field is required.');
    $config->save();
  }

  /**
   * Tests configuration export/import.
   */
  public function testConfigurationExportImport(): void {
    $config = McpToolConfig::create([
      'id' => 'export_test',
      'label' => 'Export Test',
      'tool_id' => 'test:export',
      'mcp_name' => 'exported_tool',
      'description' => 'Test export',
      'status' => TRUE,
    ]);
    $config->save();

    // Get exported configuration.
    $exported = $config->toArray();

    $this->assertArrayHasKey('id', $exported);
    $this->assertArrayHasKey('label', $exported);
    $this->assertArrayHasKey('tool_id', $exported);
    $this->assertArrayHasKey('mcp_name', $exported);
    $this->assertArrayHasKey('description', $exported);
    $this->assertArrayHasKey('status', $exported);

    // Verify export values.
    $this->assertEquals('export_test', $exported['id']);
    $this->assertEquals('test:export', $exported['tool_id']);
    $this->assertEquals('exported_tool', $exported['mcp_name']);
  }

}
