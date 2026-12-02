<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Resource;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a resource provider's list is built once per cache lifetime.
 *
 * Every /mcp request builds the server, and every build registers the
 * listed resources, so the test counts getResources() calls across
 * requests.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ResourceListCacheTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'tool',
    'mcp_server',
    'mcp_server_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
  }

  /**
   * The list is built again only after a tag, config or max-age change.
   */
  public function testListIsBuiltOncePerCacheLifetime(): void {
    $this->setCurrentUser($this->createUser(['access mcp server']));
    $this->setProviderConfiguration(['list_cache_tags' => ['test_resource_list']]);

    // Initialize and resources/list are two requests and two server builds.
    $session_id = $this->initialize();
    $this->assertSame(['Hello'], $this->listResourceNames($session_id));
    $this->assertSame(1, $this->getResourcesCallCount());

    Cache::invalidateTags(['test_resource_list']);
    $this->assertSame(['Hello'], $this->listResourceNames($session_id));
    $this->assertSame(2, $this->getResourcesCallCount());

    Cache::invalidateTags(['mcp_server_resource_list:test_resource']);
    $this->assertSame(['Hello'], $this->listResourceNames($session_id));
    $this->assertSame(3, $this->getResourcesCallCount());

    // Saving provider configuration invalidates the cached list.
    $this->setProviderConfiguration([
      'list_cache_tags' => ['test_resource_list'],
      'forbid' => TRUE,
    ]);
    $this->listResourceNames($session_id);
    $this->listResourceNames($session_id);
    $this->assertSame(4, $this->getResourcesCallCount());

    $this->setProviderConfiguration(['list_max_age' => 0]);
    $this->listResourceNames($session_id);
    $this->listResourceNames($session_id);
    $this->assertSame(6, $this->getResourcesCallCount());
  }

  /**
   * Each caller gets the list for their own values of the declared contexts.
   */
  public function testListVariesByDeclaredContexts(): void {
    // Keep uid 1 out of the way so created users are ordinary accounts.
    $this->createUser([], 'superuser');
    $alice = $this->createUser(['access mcp server'], 'alice');
    $bob = $this->createUser(['access mcp server'], 'bob');
    $this->setProviderConfiguration(['list_cache_contexts' => ['user']]);

    $this->assertSame(['Hello alice'], $this->listResourceNamesAs($alice));
    $this->assertSame(['Hello bob'], $this->listResourceNamesAs($bob));
    $this->assertSame(['Hello alice'], $this->listResourceNamesAs($alice));
    $this->assertSame(2, $this->getResourcesCallCount());
  }

  /**
   * Opens a session for the current user.
   *
   * @return string
   *   The session ID.
   */
  private function initialize(): string {
    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'resource-list-cache', 'version' => '1.0'],
    ]));
    $session_id = $response->headers->get('Mcp-Session-Id');
    $this->assertIsString($session_id);
    return $session_id;
  }

  /**
   * Opens a session as the given account and lists its resource names.
   *
   * @return list<string>
   *   The names in the resources/list result.
   */
  private function listResourceNamesAs(AccountInterface $account): array {
    $this->setCurrentUser($account);
    return $this->listResourceNames($this->initialize());
  }

  /**
   * Sends resources/list in the given session.
   *
   * @return list<string>
   *   The names in the resources/list result.
   */
  private function listResourceNames(string $session_id): array {
    $response = $this->doRequest($this->buildJsonRpcRequest(
      'resources/list',
      session_id: $session_id,
    ));
    $this->assertSame(200, $response->getStatusCode());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    return array_column($body['result']['resources'], 'name');
  }

  /**
   * Returns how many times the test provider built its list.
   */
  private function getResourcesCallCount(): int {
    return $this->container->get('state')
      ->get('test_resource.get_resources_call_count', 0);
  }

  /**
   * Writes the test_resource configuration.
   *
   * @param array<string, mixed> $configuration
   *   The test_resource plugin configuration.
   */
  private function setProviderConfiguration(array $configuration): void {
    $this->container->get('config.factory')
      ->getEditable('mcp_server.resource_providers')
      ->set('plugins', [
        [
          'id' => 'test_resource',
          'enabled' => TRUE,
          'configuration' => ['enabled' => TRUE] + $configuration,
        ],
      ])
      ->save();
  }

}
