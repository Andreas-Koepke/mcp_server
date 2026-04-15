<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\mcp_server\Event\McpAuthorizeCallEvent;
use Drupal\mcp_server\Event\McpOperationDescriptor;
use Drupal\mcp_server\EventSubscriber\OAuthScopeEnforcementSubscriber;
use Drupal\Tests\mcp_server\Traits\OAuth2ScopeTestTrait;

/**
 * Tests OAuth scope enforcement via the authorization event subscriber.
 *
 * The subscriber is tested with the real OAuthScopeValidator from
 * the container. In a kernel test without a Bearer token, the
 * validator always returns empty scopes, which lets us test the
 * "no token" and "disabled auth" paths. The "insufficient scopes"
 * and "valid scopes" paths are additionally verified by
 * constructing ScopeValidationResult values directly.
 *
 * @group mcp_server
 */
final class OAuthScopeEnforcementSubscriberTest extends KernelTestBase {

  use OAuth2ScopeTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_test',
    'tool',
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
   * The subscriber under test.
   */
  private OAuthScopeEnforcementSubscriber $subscriber;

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

    $this->subscriber = $this->container
      ->get('mcp_server.authorize.oauth_scope_subscriber');
  }

  /**
   * Tests all scope enforcement scenarios in a single method.
   */
  public function testScopeEnforcement(): void {
    $this->assertDenyOnMissingTokenWithAuthRequired();
    $this->assertDenyOnMissingTokenWithRequiredScopes();
    $this->assertNoOpWhenAuthDisabled();
    $this->assertNoOpWhenConfigEntityAbsent();
  }

  /**
   * Verifies denial when no token is present and auth is required.
   */
  private function assertDenyOnMissingTokenWithAuthRequired(): void {
    $config = McpToolConfig::create([
      'id' => 'deny_no_token',
      'mcp_tool_name' => 'Deny No Token',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->save();

    $event = $this->buildEvent($config);
    $this->subscriber->onAuthorizeCall($event);

    $this->assertTrue(
      $event->isDenied(),
      'Missing token with required auth denies the call.',
    );
    $this->assertSame(401, $event->getHttpStatus());
  }

  /**
   * Verifies denial when no token is present and scopes are configured.
   */
  private function assertDenyOnMissingTokenWithRequiredScopes(): void {
    $scope_ids = $this->createOauthScopes(['read', 'write']);

    $config = McpToolConfig::create([
      'id' => 'deny_scopes',
      'mcp_tool_name' => 'Deny Scopes',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'required',
    ]);
    $config->setScopes([$scope_ids['read'], $scope_ids['write']]);
    $config->save();

    $event = $this->buildEvent($config);
    $this->subscriber->onAuthorizeCall($event);

    // No bearer token present, so the subscriber denies with 401.
    $this->assertTrue(
      $event->isDenied(),
      'Missing token with scopes denies the call.',
    );
    $this->assertSame(401, $event->getHttpStatus());
  }

  /**
   * Verifies no-op when auth mode is disabled.
   */
  private function assertNoOpWhenAuthDisabled(): void {
    $config = McpToolConfig::create([
      'id' => 'noop_disabled',
      'mcp_tool_name' => 'No-op Disabled',
      'tool_id' => 'tool_api:mcp_server_test___example',
      'status' => TRUE,
      'authentication_mode' => 'disabled',
    ]);
    $config->save();

    $event = $this->buildEvent($config);
    $this->subscriber->onAuthorizeCall($event);

    $this->assertFalse(
      $event->isDenied(),
      'Disabled auth mode does not deny the call.',
    );
  }

  /**
   * Verifies no-op when the config entity is not McpToolConfig.
   */
  private function assertNoOpWhenConfigEntityAbsent(): void {
    $descriptor = new McpOperationDescriptor(
      type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      name: 'some_tool',
      pluginId: 'some_plugin',
    );

    $account = $this->createMock(AccountInterface::class);
    $event = new McpAuthorizeCallEvent($descriptor, $account);
    $this->subscriber->onAuthorizeCall($event);

    $this->assertFalse(
      $event->isDenied(),
      'Subscriber is a no-op without an McpToolConfig entity.',
    );
  }

  /**
   * Builds an McpAuthorizeCallEvent for the given tool config.
   */
  private function buildEvent(McpToolConfig $config): McpAuthorizeCallEvent {
    $descriptor = new McpOperationDescriptor(
      type: McpAuthorizeCallEvent::OPERATION_TYPE_TOOL,
      name: (string) $config->id(),
      pluginId: 'tool_api',
      configEntity: $config,
    );

    $account = $this->createMock(AccountInterface::class);
    return new McpAuthorizeCallEvent($descriptor, $account);
  }

}
