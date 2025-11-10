<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Exception\AuthenticationRequiredException;
use Drupal\mcp_server\McpBridgeService;
use Drupal\user\Entity\User;

/**
 * Tests authentication mode configuration and enforcement.
 *
 * @group mcp_server
 */
final class McpAuthenticationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test_tool',
    'user',
    'system',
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
    $this->installConfig(['tool', 'mcp_server', 'system']);
    $this->mcpBridge = $this->container->get('mcp_server.bridge');
  }

  /**
   * Test entity authentication mode configuration.
   */
  public function testEntityAuthenticationMode(): void {
    // Test default value is 'optional'.
    $config = McpToolConfig::create([
      'id' => 'test_auth_default',
      'label' => 'Test Auth Default',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ]);
    $this->assertEquals('optional', $config->getAuthenticationMode());

    // Test setter with valid value.
    $config->setAuthenticationMode('required');
    $this->assertEquals('required', $config->getAuthenticationMode());

    // Test setter with another valid value.
    $config->setAuthenticationMode('disabled');
    $this->assertEquals('disabled', $config->getAuthenticationMode());

    // Test isAuthenticationRequired() returns TRUE for 'required'.
    $config->setAuthenticationMode('required');
    $this->assertTrue($config->isAuthenticationRequired());

    // Test isAuthenticationRequired() returns FALSE for 'optional'.
    $config->setAuthenticationMode('optional');
    $this->assertFalse($config->isAuthenticationRequired());

    // Test isAuthenticationRequired() returns FALSE for 'disabled'.
    $config->setAuthenticationMode('disabled');
    $this->assertFalse($config->isAuthenticationRequired());
  }

  /**
   * Test setter validation with invalid authentication mode.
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

  /**
   * Test service allows authenticated users with required mode.
   */
  public function testServiceRequiredModeWithAuthenticatedUser(): void {
    // Create an authenticated user.
    $user = User::create([
      'name' => 'test_user',
      'uid' => 2,
    ]);
    $user->save();

    // Set the current user to the authenticated user.
    $this->container->get('current_user')->setAccount($user);

    // Create tool config with required mode.
    $config = McpToolConfig::create([
      'id' => 'auth_required',
      'label' => 'Auth Required',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'auth_required_tool',
      'status' => TRUE,
    ]);
    $config->setAuthenticationMode('required');
    $config->save();

    // Execution should NOT throw an exception with authenticated user.
    // We only care that authentication check passes, not the full execution.
    try {
      $this->mcpBridge->executeMcpTool('auth_required_tool', [
        'message' => 'Test with auth',
      ]);
      // If we get here, authentication check passed (no exception).
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException $e) {
      // Authentication check failed - this should not happen.
      $this->fail('Authentication check failed for authenticated user');
    }
  }

  /**
   * Test service throws exception for anonymous users with required mode.
   */
  public function testServiceRequiredModeWithAnonymousUser(): void {
    // Ensure current user is anonymous (UID 0).
    $anonymous = User::getAnonymousUser();
    $this->container->get('current_user')->setAccount($anonymous);

    // Create tool config with required mode.
    $config = McpToolConfig::create([
      'id' => 'auth_required_anon',
      'label' => 'Auth Required Anon',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'auth_required_anon_tool',
      'status' => TRUE,
    ]);
    $config->setAuthenticationMode('required');
    $config->save();

    // Expect exception for anonymous user.
    $this->expectException(AuthenticationRequiredException::class);
    $this->expectExceptionMessage('Authentication required for tool "auth_required_anon_tool" (mode: required)');

    $this->mcpBridge->executeMcpTool('auth_required_anon_tool', [
      'message' => 'Should fail',
    ]);
  }

  /**
   * Test service allows anonymous users with optional mode.
   */
  public function testServiceOptionalModeWithAnonymous(): void {
    // Ensure current user is anonymous.
    $anonymous = User::getAnonymousUser();
    $this->container->get('current_user')->setAccount($anonymous);

    // Create tool config with optional mode (default).
    $config = McpToolConfig::create([
      'id' => 'auth_optional',
      'label' => 'Auth Optional',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'auth_optional_tool',
      'status' => TRUE,
    ]);
    // Optional is the default, but set it explicitly for clarity.
    $config->setAuthenticationMode('optional');
    $config->save();

    // Execution should NOT throw exception even with anonymous user.
    // We only care that authentication check passes, not the full execution.
    try {
      $this->mcpBridge->executeMcpTool('auth_optional_tool', [
        'message' => 'Optional auth test',
      ]);
      // If we get here, authentication check passed (no exception).
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException $e) {
      // Authentication check failed - this should not happen with optional mode.
      $this->fail('Authentication check failed for anonymous user with optional mode');
    }
  }

  /**
   * Test service skips checks with disabled mode (fast path).
   */
  public function testServiceDisabledModeSkipsChecks(): void {
    // Ensure current user is anonymous.
    $anonymous = User::getAnonymousUser();
    $this->container->get('current_user')->setAccount($anonymous);

    // Create tool config with disabled mode.
    $config = McpToolConfig::create([
      'id' => 'auth_disabled',
      'label' => 'Auth Disabled',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'auth_disabled_tool',
      'status' => TRUE,
    ]);
    $config->setAuthenticationMode('disabled');
    $config->save();

    // Execution should NOT throw exception - fast path bypasses all checks.
    // We only care that authentication check is skipped, not the full execution.
    try {
      $this->mcpBridge->executeMcpTool('auth_disabled_tool', [
        'message' => 'Disabled mode test',
      ]);
      // If we get here, authentication check was skipped (no exception).
      $this->assertTrue(TRUE);
    }
    catch (AuthenticationRequiredException $e) {
      // Authentication check failed - should not happen with disabled mode.
      $this->fail('Authentication check failed with disabled mode (should be skipped)');
    }
  }

  /**
   * Test authentication mode persists through save/load cycle.
   */
  public function testAuthenticationModePersistence(): void {
    // Create and save config with required mode.
    $config = McpToolConfig::create([
      'id' => 'persist_test',
      'label' => 'Persist Test',
      'tool_id' => 'mcp_server_test:example',
      'status' => TRUE,
    ]);
    $config->setAuthenticationMode('required');
    $config->save();

    // Load the config and verify the mode persisted.
    $loaded = McpToolConfig::load('persist_test');
    $this->assertInstanceOf(McpToolConfig::class, $loaded);
    $this->assertEquals('required', $loaded->getAuthenticationMode());
    $this->assertTrue($loaded->isAuthenticationRequired());

    // Update to disabled and verify.
    $loaded->setAuthenticationMode('disabled');
    $loaded->save();

    $reloaded = McpToolConfig::load('persist_test');
    $this->assertEquals('disabled', $reloaded->getAuthenticationMode());
    $this->assertFalse($reloaded->isAuthenticationRequired());
  }

}
