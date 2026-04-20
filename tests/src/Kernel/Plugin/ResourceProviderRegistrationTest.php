<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Capability\RegistryInterface;
use Mcp\Server;
use Mcp\Server\Handler\Request\ReadResourceHandler;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that ResourceProvider plugins register in the SDK resource registry.
 *
 * Uses reflection to drill into the built Mcp\Server, because the SDK exposes
 * no public accessor for the underlying resource registry. Verifies both the
 * metadata of the registered resource and the runtime semantics of the
 * handler closure (allowed, forbidden, missing).
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ResourceProviderRegistrationTest extends KernelTestBase {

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
    $this->installConfig(['mcp_server']);
  }

  /**
   * Exercises discovery and handler branches for the test provider.
   */
  public function testResourceProviderRegistration(): void {
    $this->assertProviderDiscovered();
    $this->assertResourceRegisteredInSdk();
    $this->assertAllowedHandlerReturnsContent();
    $this->assertForbiddenHandlerThrowsAuthorization();
    $this->assertMissingHandlerThrowsRuntime();
  }

  /**
   * The test provider is discovered by the manager.
   */
  private function assertProviderDiscovered(): void {
    $manager = $this->container
      ->get('plugin.manager.mcp_server.resource_provider');
    $definitions = $manager->getDefinitions();
    $this->assertArrayHasKey('test_resource', $definitions);
    $this->assertSame('test_resource', $definitions['test_resource']['id']);
  }

  /**
   * The configured provider registers its resource in the SDK registry.
   */
  private function assertResourceRegisteredInSdk(): void {
    $this->setProviderConfiguration(['forbid' => FALSE, 'missing' => FALSE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);

    $reference = $registry->getResource('test://hello', FALSE);
    $this->assertInstanceOf(ResourceReference::class, $reference);
    $this->assertSame('test://hello', $reference->resource->uri);
    $this->assertSame('Hello', $reference->resource->name);
    $this->assertSame('application/json', $reference->resource->mimeType);
  }

  /**
   * The handler closure returns the provider's content for the known URI.
   */
  private function assertAllowedHandlerReturnsContent(): void {
    $this->setProviderConfiguration(['forbid' => FALSE, 'missing' => FALSE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    $result = ($reference->handler)();
    $this->assertIsArray($result);
    $this->assertSame('test://hello', $result['uri']);
    $this->assertSame('application/json', $result['mimeType']);
    $this->assertSame('{"hello":"world"}', $result['text']);
  }

  /**
   * A forbidden checkAccess() surfaces as McpAuthorizationDeniedException.
   */
  private function assertForbiddenHandlerThrowsAuthorization(): void {
    $this->setProviderConfiguration(['forbid' => TRUE, 'missing' => FALSE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    try {
      ($reference->handler)();
      $this->fail('Expected McpAuthorizationDeniedException was not thrown.');
    }
    catch (McpAuthorizationDeniedException $exception) {
      $this->assertStringContainsString('test://hello', $exception->getMessage());
    }
  }

  /**
   * A NULL getResourceContent() surfaces as a RuntimeException.
   */
  private function assertMissingHandlerThrowsRuntime(): void {
    $this->setProviderConfiguration(['forbid' => FALSE, 'missing' => TRUE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    try {
      ($reference->handler)();
      $this->fail('Expected RuntimeException was not thrown.');
    }
    catch (McpAuthorizationDeniedException $exception) {
      $this->fail('Authorization exception should not fire for missing content.');
    }
    catch (\RuntimeException $exception) {
      $this->assertStringContainsString('Resource not found', $exception->getMessage());
    }
  }

  /**
   * Writes the test_resource configuration and flushes factory caches.
   */
  private function setProviderConfiguration(array $configuration): void {
    $this->container->get('config.factory')
      ->getEditable('mcp_server.resource_providers')
      ->set('plugins', [
        [
          'id' => 'test_resource',
          'enabled' => TRUE,
          'configuration' => [
            'enabled' => TRUE,
          ] + $configuration,
        ],
      ])
      ->save();
  }

  /**
   * Builds a fresh MCP server via the factory.
   */
  private function buildServer(): Server {
    return $this->container->get('mcp_server.server.factory')->create();
  }

  /**
   * Reflects into the built server to recover the SDK resource registry.
   */
  private function extractRegistry(Server $server): RegistryInterface {
    $protocol = (new \ReflectionProperty($server, 'protocol'))
      ->getValue($server);
    $handlers = (new \ReflectionProperty($protocol, 'requestHandlers'))
      ->getValue($protocol);

    foreach ($handlers as $handler) {
      if ($handler instanceof ReadResourceHandler) {
        return (new \ReflectionProperty($handler, 'referenceProvider'))
          ->getValue($handler);
      }
    }
    $this->fail('ReadResourceHandler not found in server protocol.');
  }

}
