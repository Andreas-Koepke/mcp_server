<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\McpBridgeService;
use Drupal\mcp_server\Exception\InsufficientScopeException;
use Drupal\mcp_server\Exception\AuthenticationRequiredException;
use Drupal\user\Entity\User;

/**
 * Kernel tests for OAuth scope validation integration.
 *
 * These tests focus on the critical integration paths:
 * - McpToolConfig scope field persistence
 * - Scope enforcement in required authentication mode
 * - Scope warnings in optional authentication mode
 * - Disabled authentication mode (no checks)
 *
 * @group mcp_server
 */
final class OAuthScopeIntegrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test_tool',
    'system',
    'user',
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
    $this->installConfig(['tool', 'mcp_server']);
    $this->installEntitySchema('user');
    $this->mcpBridge = $this->container->get('mcp_server.bridge');
  }

  /**
   * Tests McpToolConfig scope field persistence and retrieval.
   */
  public function testScopeFieldPersistence(): void {
    $scopes = ['read', 'write', 'delete'];

    // Create config with scopes.
    $config = McpToolConfig::create([
      'id' => 'test_scopes',
      'label' => 'Test Scopes',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes($scopes);
    $config->save();

    // Reload and verify scopes persisted.
    $storage = $this->container->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache();
    $loaded = $storage->load('test_scopes');

    $this->assertInstanceOf(McpToolConfig::class, $loaded);
    $this->assertEquals($scopes, $loaded->getScopes());
  }

  /**
   * Tests empty scopes array persistence.
   */
  public function testEmptyScopesPersistence(): void {
    $config = McpToolConfig::create([
      'id' => 'no_scopes',
      'label' => 'No Scopes',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ]);
    $config->setScopes([]);
    $config->save();

    $storage = $this->container->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache();
    $loaded = $storage->load('no_scopes');

    $this->assertEquals([], $loaded->getScopes());
  }

  /**
   * Tests disabled authentication mode allows anonymous access.
   */
  public function testDisabledAuthenticationModeAllowsAnonymous(): void {
    // Create tool with disabled authentication.
    $config = McpToolConfig::create([
      'id' => 'disabled_auth',
      'label' => 'Disabled Auth',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'disabled_test',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ]);
    $config->setScopes(['admin']);
    $config->save();

    // Execute as anonymous user - should not throw authentication exception.
    // We don't care about tool execution success, only that auth doesn't block.
    try {
      $this->mcpBridge->executeMcpTool('disabled_test', [
        'message' => 'test message',
      ]);
      // If we get here without exception, test passes.
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException | InsufficientScopeException $e) {
      $this->fail('Should not throw auth exception in disabled mode: ' . $e->getMessage());
    }
  }

  /**
   * Tests required authentication mode blocks anonymous users.
   */
  public function testRequiredAuthenticationModeBlocksAnonymous(): void {
    $config = McpToolConfig::create([
      'id' => 'required_auth',
      'label' => 'Required Auth',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'required_test',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->save();

    $this->expectException(AuthenticationRequiredException::class);
    $this->mcpBridge->executeMcpTool('required_test', ['message' => 'test']);
  }

  /**
   * Tests required mode with empty scopes allows any authenticated user.
   */
  public function testRequiredModeEmptyScopesAllowsAuthenticated(): void {
    // Create authenticated user.
    $user = User::create([
      'name' => 'test_user',
      'status' => 1,
    ]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);

    $config = McpToolConfig::create([
      'id' => 'empty_scopes',
      'label' => 'Empty Scopes',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'empty_scopes_test',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes([]);
    $config->save();

    // Should not throw exception (no scope restrictions for authenticated user).
    try {
      $this->mcpBridge->executeMcpTool('empty_scopes_test', [
        'message' => 'test message',
      ]);
      // If we get here, auth passed.
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException | InsufficientScopeException $e) {
      $this->fail('Should not throw auth exception with empty scopes: ' . $e->getMessage());
    }
  }

  /**
   * Tests optional authentication mode allows anonymous access.
   */
  public function testOptionalAuthenticationModeAllowsAnonymous(): void {
    $config = McpToolConfig::create([
      'id' => 'optional_auth',
      'label' => 'Optional Auth',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'optional_test',
      'status' => TRUE,
      'authentication_mode' => 'optional',
    ]);
    $config->setScopes(['admin']);
    $config->save();

    // Should not throw exception for anonymous user in optional mode.
    try {
      $this->mcpBridge->executeMcpTool('optional_test', [
        'message' => 'test message',
      ]);
      // If we get here, auth passed.
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException | InsufficientScopeException $e) {
      $this->fail('Should not throw auth exception in optional mode: ' . $e->getMessage());
    }
  }

  /**
   * Tests scope validation with authenticated user but no token.
   *
   * When user is authenticated but there's no OAuth token (e.g., session auth),
   * required mode with scopes should fail due to missing token scopes.
   */
  public function testRequiredModeWithScopesFailsWithoutToken(): void {
    // Create authenticated user.
    $user = User::create([
      'name' => 'test_user',
      'status' => 1,
    ]);
    $user->save();
    $this->container->get('current_user')->setAccount($user);

    $config = McpToolConfig::create([
      'id' => 'with_scopes',
      'label' => 'With Scopes',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'scopes_test',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes(['read', 'write']);
    $config->save();

    $this->expectException(InsufficientScopeException::class);
    $this->mcpBridge->executeMcpTool('scopes_test', ['message' => 'test']);
  }

  /**
   * Tests authentication mode setter validation.
   */
  public function testAuthenticationModeValidation(): void {
    $config = McpToolConfig::create([
      'id' => 'mode_test',
      'label' => 'Mode Test',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ]);

    // Valid modes should work.
    $config->setAuthenticationMode('required');
    $this->assertEquals('required', $config->getAuthenticationMode());

    $config->setAuthenticationMode('optional');
    $this->assertEquals('optional', $config->getAuthenticationMode());

    $config->setAuthenticationMode('disabled');
    $this->assertEquals('disabled', $config->getAuthenticationMode());

    // Invalid mode should throw exception.
    $this->expectException(\InvalidArgumentException::class);
    $config->setAuthenticationMode('invalid');
  }

}
