<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Applies the mcp_server.base_path container parameter to the MCP routes.
 *
 * The default server route (mcp_server.handle) is moved to the base path
 * itself; the per-server route (mcp_server.handle_server) keeps its
 * {mcp_server} slug under the same prefix.
 *
 * Override the path in your services.yml:
 * @code
 * parameters:
 *   mcp_server.base_path: '/mcp'
 * @endcode
 */
final class McpRouteSubscriber extends RouteSubscriberBase {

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
    $collection->get('mcp_server.handle')
      ?->setPath($this->basePath);
    $collection->get('mcp_server.handle_server')
      ?->setPath($this->basePath . '/{mcp_server}');
  }

}
