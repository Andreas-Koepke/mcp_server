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
  protected static $modules = [
    'tool',
    'mcp_server',
    'simple_oauth',
    'consumers',
    'serialization',
    'user',
    'system',
    'file',
    'image',
    'options',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('oauth2_token');
    $this->installConfig(['user', 'simple_oauth', 'tool', 'mcp_server']);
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
   * Tests setter validation with invalid authentication mode.
   */
  public function testAuthenticationModeValidation(): void {
    $config = McpToolConfig::create([
      'id' => 'test_auth_validation',
      'label' => 'Test Auth Validation',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ]);

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Invalid authentication mode');
    $config->setAuthenticationMode('invalid_mode');
  }

}
