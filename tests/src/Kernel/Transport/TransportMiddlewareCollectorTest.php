<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Transport;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Mcp\Server\Transport\Http\Middleware\ProtocolVersionMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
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
#[RunTestsInSeparateProcesses]
final class TransportMiddlewareCollectorTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['mcp_server'];

  /**
   * The tag collects middleware; ProtocolVersionMiddleware only on sdk 0.7.
   *
   * From mcp/sdk 0.8 the transport applies it to handshake-era requests
   * itself, so McpServerServiceProvider leaves it out of the custom list.
   */
  public function testCollectsTaggedMiddleware(): void {
    $middleware = $this->container
      ->get('mcp_server.transport_middleware_collector')
      ->getMiddleware();

    $this->assertContainsOnlyInstancesOf(MiddlewareInterface::class, $middleware);
    $protocol_version = array_filter(
      $middleware,
      static fn (MiddlewareInterface $entry): bool => $entry instanceof ProtocolVersionMiddleware,
    );
    // @phpstan-ignore function.alreadyNarrowedType (false on mcp/sdk 0.7)
    if (method_exists(StreamableHttpTransport::class, 'handshakeMiddleware')) {
      $this->assertSame([], $protocol_version);
    }
    else {
      $this->assertInstanceOf(ProtocolVersionMiddleware::class, $middleware[0]);
    }
  }

}
