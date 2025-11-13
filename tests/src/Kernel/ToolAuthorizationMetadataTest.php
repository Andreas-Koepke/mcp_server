<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\McpBridgeService;

/**
 * Tests tool authorization metadata in tools list.
 *
 * @group mcp_server
 */
final class ToolAuthorizationMetadataTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test_tool',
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
   * The MCP bridge service.
   */
  private McpBridgeService $mcpBridge;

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
    $this->mcpBridge = $this->container->get('mcp_server.bridge');
  }

  /**
   * Tests authorization field for required auth mode.
   */
  public function testRequiredAuthorization(): void {
    // Create tool config with required auth.
    McpToolConfig::create([
      'id' => 'required_tool',
      'label' => 'Required Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'required_tool',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['test:read', 'test:write'],
    ])->save();

    // Get enabled tools.
    $tools = $this->mcpBridge->getEnabledTools();

    // Find our tool.
    $this->assertArrayHasKey('required_tool', $tools);
    $tool = $tools['required_tool'];

    // Verify authorization field exists.
    $this->assertArrayHasKey('authorization', $tool);
    $this->assertSame('oauth2', $tool['authorization']['method']);
    $this->assertSame('required', $tool['authorization']['mode']);
    $this->assertContains('test:read', $tool['authorization']['requiredScopes']);
    $this->assertContains('test:write', $tool['authorization']['requiredScopes']);
  }

  /**
   * Tests no authorization field for disabled auth mode.
   */
  public function testDisabledAuthorization(): void {
    // Create tool config with disabled auth.
    McpToolConfig::create([
      'id' => 'disabled_tool',
      'label' => 'Disabled Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'disabled_tool',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ])->save();

    // Get enabled tools.
    $tools = $this->mcpBridge->getEnabledTools();

    // Find our tool.
    $this->assertArrayHasKey('disabled_tool', $tools);
    $tool = $tools['disabled_tool'];

    // Authorization field should not exist.
    $this->assertArrayNotHasKey('authorization', $tool);
  }

  /**
   * Tests optional auth mode handling.
   */
  public function testOptionalAuthorization(): void {
    // Create tool config with optional auth.
    McpToolConfig::create([
      'id' => 'optional_tool',
      'label' => 'Optional Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'optional_tool',
      'status' => TRUE,
      'authentication_mode' => 'optional',
      'scopes' => ['optional:scope'],
    ])->save();

    // Get enabled tools.
    $tools = $this->mcpBridge->getEnabledTools();

    // Find our tool.
    $this->assertArrayHasKey('optional_tool', $tools);
    $tool = $tools['optional_tool'];

    // Verify authorization field exists with optional mode.
    $this->assertArrayHasKey('authorization', $tool);
    $this->assertSame('oauth2', $tool['authorization']['method']);
    $this->assertSame('optional', $tool['authorization']['mode']);
    $this->assertContains('optional:scope', $tool['authorization']['requiredScopes']);
  }

  /**
   * Tests empty scopes array in authorization.
   */
  public function testEmptyScopes(): void {
    // Create tool config with required auth but no scopes.
    McpToolConfig::create([
      'id' => 'no_scopes_tool',
      'label' => 'No Scopes Tool',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'no_scopes_tool',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => [],
    ])->save();

    // Get enabled tools.
    $tools = $this->mcpBridge->getEnabledTools();

    // Find our tool.
    $this->assertArrayHasKey('no_scopes_tool', $tools);
    $tool = $tools['no_scopes_tool'];

    // Verify authorization field exists with empty scopes.
    $this->assertArrayHasKey('authorization', $tool);
    $this->assertSame('oauth2', $tool['authorization']['method']);
    $this->assertSame('required', $tool['authorization']['mode']);
    $this->assertIsArray($tool['authorization']['requiredScopes']);
    $this->assertEmpty($tool['authorization']['requiredScopes']);
  }

  /**
   * Tests multiple tools with different auth modes.
   */
  public function testMultipleToolsWithDifferentAuthModes(): void {
    // Create tools with different auth modes.
    McpToolConfig::create([
      'id' => 'tool1',
      'label' => 'Tool 1',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'tool1',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['scope1'],
    ])->save();

    McpToolConfig::create([
      'id' => 'tool2',
      'label' => 'Tool 2',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'tool2',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ])->save();

    McpToolConfig::create([
      'id' => 'tool3',
      'label' => 'Tool 3',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'tool3',
      'status' => TRUE,
      'authentication_mode' => 'optional',
      'scopes' => ['scope3'],
    ])->save();

    // Get enabled tools.
    $tools = $this->mcpBridge->getEnabledTools();

    // Verify all three tools are present.
    $this->assertCount(3, $tools);

    // Verify tool1 has required auth.
    $this->assertArrayHasKey('authorization', $tools['tool1']);
    $this->assertSame('required', $tools['tool1']['authorization']['mode']);

    // Verify tool2 has no auth field.
    $this->assertArrayNotHasKey('authorization', $tools['tool2']);

    // Verify tool3 has optional auth.
    $this->assertArrayHasKey('authorization', $tools['tool3']);
    $this->assertSame('optional', $tools['tool3']['authorization']['mode']);
  }

}
