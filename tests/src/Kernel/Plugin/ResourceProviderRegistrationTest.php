<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\KernelTests\KernelTestBase;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Capability\RegistryInterface;
use Mcp\Exception\ResourceNotFoundException;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Server;
use Mcp\Server\Handler\Request\ReadResourceHandler;
use Mcp\Server\Session\SessionInterface;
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
    $this->assertForbiddenHandlerThrowsNotFound();
    $this->assertMissingHandlerThrowsNotFound();
    $this->assertCacheHitShortCircuitsGeneration();
    $this->assertMaxAgeZeroSkipsCaching();
  }

  /**
   * The test provider is discovered by the manager.
   */
  private function assertProviderDiscovered(): void {
    $manager = $this->container
      ->get('plugin.manager.mcp_server.resource_provider');
    $definitions = $manager->getDefinitions();
    $this->assertArrayHasKey('test_resource', $definitions);
    $this->assertSame('test_resource', $definitions['test_resource']->id());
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
    $this->assertSame(['test/custom' => 'descriptor'], $reference->resource->meta);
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

    $result = ($reference->handler)($this->argumentBag('test://hello'));
    $this->assertInstanceOf(TextResourceContents::class, $result);
    $this->assertSame('test://hello', $result->uri);
    $this->assertSame('application/json', $result->mimeType);
    $this->assertSame('{"hello":"world"}', $result->text);
    $this->assertSame(['test/custom' => 'content'], $result->meta);
  }

  /**
   * A forbidden checkAccess() surfaces as ResourceNotFoundException.
   */
  private function assertForbiddenHandlerThrowsNotFound(): void {
    $this->setProviderConfiguration(['forbid' => TRUE, 'missing' => FALSE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    try {
      ($reference->handler)($this->argumentBag('test://hello'));
      $this->fail('Expected ResourceNotFoundException was not thrown.');
    }
    catch (ResourceNotFoundException $exception) {
      $this->assertSame('test://hello', $exception->uri);
    }
  }

  /**
   * A NULL getResourceContent() surfaces as ResourceNotFoundException.
   */
  private function assertMissingHandlerThrowsNotFound(): void {
    // The previous assertion may have cached content for this URI; clear it so
    // the handler actually invokes getResourceContent() rather than short-
    // circuiting via a cache hit.
    $this->container->get('cache.default')->deleteAll();
    $this->setProviderConfiguration(['forbid' => FALSE, 'missing' => TRUE]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    try {
      ($reference->handler)($this->argumentBag('test://hello'));
      $this->fail('Expected ResourceNotFoundException was not thrown.');
    }
    catch (ResourceNotFoundException $exception) {
      $this->assertSame('test://hello', $exception->uri);
    }
  }

  /**
   * Cache-hit: second handler invocation returns stored content, no re-gen.
   */
  private function assertCacheHitShortCircuitsGeneration(): void {
    $this->container->get('state')
      ->set('test_resource.get_content_call_count', 0);

    $this->setProviderConfiguration([
      'forbid' => FALSE,
      'missing' => FALSE,
      'max_age' => NULL,
    ]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    $first = ($reference->handler)($this->argumentBag('test://hello'));
    $second = ($reference->handler)($this->argumentBag('test://hello'));

    $this->assertInstanceOf(TextResourceContents::class, $first);
    $this->assertEquals($first, $second);
    $this->assertSame(['test/custom' => 'content'], $second->meta);

    $count = $this->container->get('state')
      ->get('test_resource.get_content_call_count', 0);
    $this->assertSame(1, $count,
      'getResourceContent() called exactly once; second was a cache hit.');
  }

  /**
   * Max-age 0: content generated on every call, never cached.
   */
  private function assertMaxAgeZeroSkipsCaching(): void {
    // Clear cached entries from previous assertions so max-age=0 is exercised.
    $this->container->get('cache.default')->deleteAll();
    $this->container->get('state')
      ->set('test_resource.get_content_call_count', 0);

    $this->setProviderConfiguration([
      'forbid' => FALSE,
      'missing' => FALSE,
      'max_age' => 0,
    ]);
    $server = $this->buildServer();
    $registry = $this->extractRegistry($server);
    $reference = $registry->getResource('test://hello', FALSE);
    assert($reference instanceof ResourceReference);

    ($reference->handler)($this->argumentBag('test://hello'));
    ($reference->handler)($this->argumentBag('test://hello'));

    $count = $this->container->get('state')
      ->get('test_resource.get_content_call_count', 0);
    $this->assertSame(2, $count,
      'getResourceContent() called twice; max-age:0 skips caching.');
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
   * Builds the argument bag the SDK passes to a registered resource handler.
   *
   * ExplicitElementLoader binds resource handlers to closures that read 'uri'
   * and '_session' from this bag, so direct invocations must mirror its shape.
   */
  private function argumentBag(string $uri): array {
    return [
      'uri' => $uri,
      '_session' => $this->createMock(SessionInterface::class),
    ];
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
