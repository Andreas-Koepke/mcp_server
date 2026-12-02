<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Applies the mcp_server.base_path container parameter to the MCP routes.
 *
 * Override the path in your services.yml:
 * @code
 * parameters:
 *   mcp_server.base_path: '/mcp'
 * @endcode
 */
final class McpRouteSubscriber extends RouteSubscriberBase {

  /**
   * Route serving the server chosen by the resolver chain.
   */
  public const ROUTE_BASE = 'mcp_server.handle';

  /**
   * Route serving one server by machine name.
   */
  public const ROUTE_SERVER = 'mcp_server.handle_server';

  /**
   * Both MCP endpoint routes.
   */
  public const ROUTES = [self::ROUTE_BASE, self::ROUTE_SERVER];

  public function __construct(private readonly string $basePath) {
    assert(
      str_starts_with($this->basePath, '/'),
      sprintf('mcp_server.base_path must start with "/", got "%s".', $this->basePath),
    );
    assert(
      !str_ends_with($this->basePath, '/'),
      sprintf('mcp_server.base_path must not end with "/", got "%s".', $this->basePath),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    $collection->get(self::ROUTE_BASE)?->setPath($this->basePath);
    $collection->get(self::ROUTE_SERVER)?->setPath($this->basePath . '/{mcp_server}');
  }

}
