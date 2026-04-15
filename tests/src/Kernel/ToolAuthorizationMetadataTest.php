<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Drupal\mcp_server\Plugin\ToolRegistration;
use Drupal\Tests\mcp_server\Traits\OAuth2ScopeTestTrait;

/**
 * Tests tool authorization metadata via config entities and registrations.
 *
 * @group mcp_server
 */
final class ToolAuthorizationMetadataTest extends KernelTestBase {

  use OAuth2ScopeTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test',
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
   * Tests authorization metadata on config entities and registrations.
   */
  public function testAuthorizationMetadata(): void {
    $this->assertRequiredAuthorizationMetadata();
    $this->assertDisabledAuthorizationMetadata();
    $this->assertEmptyScopes();
    $this->assertRegistrationCarriesConfigEntity();
  }

  /**
   * Verifies config entity exposes required auth metadata.
   */
  private function assertRequiredAuthorizationMetadata(): void {
    $scope_ids = $this->createOauthScopes([
      'test:read',
      'test:write',
    ]);

    $config = McpToolConfig::create([
      'id' => 'required_tool',
      'mcp_tool_name' => 'required_tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes([$scope_ids['test:read'], $scope_ids['test:write']]);
    $config->save();

    $this->assertTrue($config->isAuthenticationRequired());
    $this->assertTrue($config->requiresAuthentication());

    $scope_names = $config->getScopeNames();
    $this->assertContains('test:read', $scope_names);
    $this->assertContains('test:write', $scope_names);
  }

  /**
   * Verifies disabled auth mode has no scope requirements.
   */
  private function assertDisabledAuthorizationMetadata(): void {
    McpToolConfig::create([
      'id' => 'disabled_tool',
      'mcp_tool_name' => 'disabled_tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ])->save();

    $storage = $this->container
      ->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache(['disabled_tool']);
    $loaded = $storage->load('disabled_tool');
    assert($loaded instanceof McpToolConfig);

    $this->assertFalse($loaded->isAuthenticationRequired());
    $this->assertFalse($loaded->requiresAuthentication());
  }

  /**
   * Verifies empty scopes with required auth.
   */
  private function assertEmptyScopes(): void {
    $config = McpToolConfig::create([
      'id' => 'no_scopes_tool',
      'mcp_tool_name' => 'no_scopes_tool',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes([]);
    $config->save();

    $this->assertTrue($config->isAuthenticationRequired());
    $this->assertEmpty($config->getScopeNames());
  }

  /**
   * Verifies ToolRegistration carries the config entity reference.
   */
  private function assertRegistrationCarriesConfigEntity(): void {
    $tool_manager = $this->container
      ->get('plugin.manager.mcp_server.tool');
    assert($tool_manager instanceof ToolPluginManager);

    $registrations = iterator_to_array($tool_manager->getRegistrations());

    // Filter for the tools we created above.
    $found = array_filter(
      $registrations,
      static fn(ToolRegistration $r) => $r->mcpName === 'required_tool',
    );

    $this->assertNotEmpty(
      $found,
      'Registration for required_tool is found.',
    );

    $registration = reset($found);
    assert($registration instanceof ToolRegistration);

    $this->assertInstanceOf(
      McpToolConfig::class,
      $registration->configEntity,
      'Registration carries the McpToolConfig entity.',
    );
    $this->assertSame(
      'required_tool',
      (string) $registration->configEntity->id(),
    );
  }

}
