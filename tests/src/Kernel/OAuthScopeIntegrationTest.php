<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\Tests\mcp_server\Traits\OAuth2ScopeTestTrait;

/**
 * Kernel tests for OAuth scope persistence on McpToolConfig entities.
 *
 * @group mcp_server
 */
final class OAuthScopeIntegrationTest extends KernelTestBase {

  use OAuth2ScopeTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'mcp_server_test',
    'system',
    'user',
    'file',
    'image',
    'options',
    'simple_oauth',
    'consumers',
    'serialization',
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
   * Tests scope persistence and authentication mode on config entities.
   */
  public function testScopePersistenceAndAuthModes(): void {
    $this->assertScopeFieldPersistence();
    $this->assertAuthenticationModesRestricted();
  }

  /**
   * Verifies scope IDs persist correctly on McpToolConfig.
   */
  private function assertScopeFieldPersistence(): void {
    $scope_ids = $this->createOauthScopes(['read', 'write']);

    $config = McpToolConfig::create([
      'id' => 'scope_persist',
      'mcp_tool_name' => 'Scope Persist',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes([$scope_ids['read'], $scope_ids['write']]);
    $config->save();

    // Reload from storage.
    $storage = $this->container
      ->get('entity_type.manager')
      ->getStorage('mcp_tool_config');
    $storage->resetCache(['scope_persist']);
    $loaded = $storage->load('scope_persist');
    assert($loaded instanceof McpToolConfig);

    $this->assertCount(
      2,
      $loaded->getScopes(),
      'Scopes persist after save/load cycle.',
    );

    $scope_names = $loaded->getScopeNames();
    $this->assertContains('read', $scope_names);
    $this->assertContains('write', $scope_names);
  }

  /**
   * Verifies only valid authentication modes are accepted.
   */
  private function assertAuthenticationModesRestricted(): void {
    $config = McpToolConfig::create([
      'id' => 'mode_test',
      'mcp_tool_name' => 'Mode Test',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
    ]);

    $config->setAuthenticationMode('required');
    $this->assertEquals('required', $config->getAuthenticationMode());

    $config->setAuthenticationMode('disabled');
    $this->assertEquals('disabled', $config->getAuthenticationMode());

    $this->expectException(\InvalidArgumentException::class);
    $config->setAuthenticationMode('invalid');
  }

}
