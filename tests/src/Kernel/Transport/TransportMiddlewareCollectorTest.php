<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Transport;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server\Transport\Http\Middleware\ProtocolVersionMiddleware;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Kernel tests for the transport middleware collector and its tag.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Transport\TransportMiddlewareCollector
 */
#[Group('mcp_server')]
#[CoversClass(TransportMiddlewareCollector::class)]
final class TransportMiddlewareCollectorTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['mcp_server'];

  /**
   * The tag collects middleware, with ProtocolVersionMiddleware as default.
   */
  public function testCollectsTaggedMiddleware(): void {
    $middleware = $this->container
      ->get('mcp_server.transport_middleware_collector')
      ->getMiddleware();

    $this->assertContainsOnlyInstancesOf(MiddlewareInterface::class, $middleware);
    $this->assertInstanceOf(ProtocolVersionMiddleware::class, $middleware[0]);
  }

}
