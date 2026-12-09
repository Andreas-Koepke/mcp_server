<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Transport;

use Psr\Http\Server\MiddlewareInterface;

/**
 * Collects PSR-15 middleware for the MCP StreamableHttpTransport.
 *
 * Modules add middleware by tagging a service with
 * `mcp_server.transport_middleware`. The `priority` tag attribute orders the
 * stack: higher priorities run first.
 *
 * @internal
 *
 * @see \Drupal\commerce_store\Resolver\ChainStoreResolver
 */
final class TransportMiddlewareCollector {

  /**
   * The collected middleware, in priority order.
   *
   * @var \Psr\Http\Server\MiddlewareInterface[]
   */
  private array $middleware = [];

  /**
   * Adds a middleware to the stack.
   *
   * Called by the service_collector compiler pass for each tagged service,
   * in descending priority order.
   */
  public function addMiddleware(MiddlewareInterface $middleware): void {
    $this->middleware[] = $middleware;
  }

  /**
   * Gets the collected middleware.
   *
   * @return \Psr\Http\Server\MiddlewareInterface[]
   *   The middleware to pass to StreamableHttpTransport, priority-ordered.
   */
  public function getMiddleware(): array {
    return $this->middleware;
  }

}
