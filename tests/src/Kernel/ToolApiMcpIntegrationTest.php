<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\McpBridgeService;
use Drupal\mcp_server\ToolApiDiscovery;

/**
 * Tests complete end-to-end Tool API to MCP integration workflow.
 *
 * This test verifies the full integration from Tool API discovery through
 * MCP configuration to tool execution, ensuring all components work together.
 *
 * @group mcp_server
 */
final class ToolApiMcpIntegrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test_tool',
  ];

  /**
   * The Tool API discovery service.
   */
  private ToolApiDiscovery $toolApiDiscovery;

  /**
   * The MCP bridge service.
   */
  private McpBridgeService $mcpBridge;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['tool', 'mcp_server']);
    $this->toolApiDiscovery = $this->container->get('mcp_server.tool_api_discovery');
    $this->mcpBridge = $this->container->get('mcp_server.bridge');
  }

  /**
   * Tests complete end-to-end workflow from discovery to execution.
   *
   * Covers:
   * - Tool API discovery
   * - MCP configuration creation
   * - Tool appears in MCP discovery
   * - Tool execution via MCP
   * - Configuration disable/enable
   * - Error handling.
   */
  public function testCompleteIntegrationWorkflow(): void {
    // Step 1: Verify Tool API discovers test tool.
    $available_tools = $this->toolApiDiscovery->getAvailableTools();
    $this->assertArrayHasKey('mcp_server_test:example', $available_tools);

    $tool_definition = $this->toolApiDiscovery->getToolDefinition('mcp_server_test:example');
    $this->assertNotNull($tool_definition);
    $this->assertArrayHasKey('inputSchema', $tool_definition);

    // Step 2: No tools should be exposed to MCP yet (no configs).
    $enabled_mcp_tools = $this->mcpBridge->getEnabledTools();
    $this->assertEmpty($enabled_mcp_tools, 'No MCP tools should be enabled without configuration');

    // Step 3: Create MCP configuration entity.
    $config = McpToolConfig::create([
      'id' => 'integration_test',
      'label' => 'Integration Test Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'test_echo',
      'description' => 'Test tool for integration testing',
      'status' => TRUE,
    ]);
    $config->save();

    // Step 4: Verify tool now appears in MCP discovery.
    $enabled_mcp_tools = $this->mcpBridge->getEnabledTools();
    $this->assertCount(1, $enabled_mcp_tools);
    $this->assertArrayHasKey('test_echo', $enabled_mcp_tools);

    $mcp_tool = $enabled_mcp_tools['test_echo'];
    $this->assertEquals('test_echo', $mcp_tool['id']);
    $this->assertEquals('Integration Test Tool', $mcp_tool['label']);
    $this->assertEquals('Test tool for integration testing', $mcp_tool['description']);
    $this->assertEquals('mcp_server_test:example', $mcp_tool['tool_id']);

    // Verify schema was converted properly.
    $schema = $mcp_tool['inputSchema'];
    $this->assertEquals('object', $schema['type']);
    $this->assertArrayHasKey('properties', $schema);
    $this->assertArrayHasKey('message', $schema['properties']);
    $this->assertContains('message', $schema['required']);

    // Step 5: Execute tool via MCP bridge.
    $result = $this->mcpBridge->executeMcpTool('test_echo', [
      'message' => 'Integration test message',
      'prefix' => 'MCP',
      'count' => 3,
    ]);

    $this->assertIsArray($result);
    $this->assertTrue($result['success']);
    $this->assertStringContainsString('Successfully processed message', (string) $result['message']);
    $this->assertEquals(
      'MCP: Integration test message | MCP: Integration test message | MCP: Integration test message',
      $result['data']['result']
    );

    // Step 6: Compare direct Tool API execution vs MCP bridge execution.
    $direct_result = $this->toolApiDiscovery->executeTool('mcp_server_test:example', [
      'message' => 'Direct test',
    ]);

    $bridge_result = $this->mcpBridge->executeMcpTool('test_echo', [
      'message' => 'Direct test',
    ]);

    $this->assertEquals($direct_result['data']['result'], $bridge_result['data']['result'],
      'MCP bridge and direct execution should produce identical results');

    // Step 7: Disable configuration and verify tool disappears from MCP.
    $config->setStatus(FALSE);
    $config->save();

    $enabled_after_disable = $this->mcpBridge->getEnabledTools();
    $this->assertEmpty($enabled_after_disable, 'Disabled tools should not appear in MCP discovery');

    $this->assertFalse($this->mcpBridge->isToolEnabled('test_echo'));

    // Step 8: Attempt to execute disabled tool should fail.
    try {
      $this->mcpBridge->executeMcpTool('test_echo', ['message' => 'test']);
      $this->fail('Executing disabled tool should throw RuntimeException');
    }
    catch (\RuntimeException $e) {
      $this->assertStringContainsString('not found or is disabled', $e->getMessage());
    }

    // Step 9: Re-enable and verify it works again.
    $config->setStatus(TRUE);
    $config->save();

    $enabled_after_reenable = $this->mcpBridge->getEnabledTools();
    $this->assertCount(1, $enabled_after_reenable);
    $this->assertTrue($this->mcpBridge->isToolEnabled('test_echo'));
  }

  /**
   * Tests multiple tool configurations and MCP name customization.
   */
  public function testMultipleToolConfigurations(): void {
    // Create multiple configs for the same tool with different MCP names.
    McpToolConfig::create([
      'id' => 'config1',
      'label' => 'Echo Tool 1',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'echo_v1',
      'description' => 'Version 1',
      'status' => TRUE,
    ])->save();

    McpToolConfig::create([
      'id' => 'config2',
      'label' => 'Echo Tool 2',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'echo_v2',
      'description' => 'Version 2',
      'status' => TRUE,
    ])->save();

    $enabled_tools = $this->mcpBridge->getEnabledTools();
    $this->assertCount(2, $enabled_tools);
    $this->assertArrayHasKey('echo_v1', $enabled_tools);
    $this->assertArrayHasKey('echo_v2', $enabled_tools);

    // Both should execute the same underlying tool.
    $result1 = $this->mcpBridge->executeMcpTool('echo_v1', ['message' => 'test']);
    $result2 = $this->mcpBridge->executeMcpTool('echo_v2', ['message' => 'test']);

    $this->assertEquals($result1['data']['result'], $result2['data']['result']);
  }

  /**
   * Tests error handling for invalid tool IDs in configurations.
   */
  public function testInvalidToolIdHandling(): void {
    McpToolConfig::create([
      'id' => 'invalid',
      'label' => 'Invalid Tool',
      'tool_id' => 'nonexistent:invalid_tool',
      'status' => TRUE,
    ])->save();

    // Should not appear in enabled tools.
    $enabled_tools = $this->mcpBridge->getEnabledTools();
    $this->assertEmpty($enabled_tools);

    // Should not be executable.
    $this->assertFalse($this->mcpBridge->isToolEnabled('nonexistent:invalid_tool'));
  }

  /**
   * Tests schema conversion edge cases.
   */
  public function testSchemaConversionIntegration(): void {
    $definition = $this->toolApiDiscovery->getToolDefinition('mcp_server_test:example');
    $schema = $definition['inputSchema'];

    // Verify all input types are correctly converted.
    $this->assertEquals('string', $schema['properties']['message']['type']);
    $this->assertEquals('string', $schema['properties']['prefix']['type']);
    $this->assertEquals('integer', $schema['properties']['count']['type']);

    // Verify descriptions are preserved.
    $this->assertEquals('The message to echo', $schema['properties']['message']['description']);
  }

}
