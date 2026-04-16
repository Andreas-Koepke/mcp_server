<?php

declare(strict_types=1);

namespace Drupal\mcp_server_oauth\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Symfony\Component\Routing\RouteCollection;

/**
 * Appends the OAuth2 authentication provider to the MCP handle route.
 *
 * Keeps core's route free of hard dependencies on simple_oauth. When this
 * submodule is enabled the route accepts both cookie and oauth2 auth.
 */
final class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection): void {
    $route = $collection->get('mcp_server.handle');
    if ($route === NULL) {
      return;
    }

    $auth = $route->getOption('_auth') ?? [];
    if (in_array('oauth2', $auth, TRUE)) {
      return;
    }

    $auth[] = 'oauth2';
    $route->setOption('_auth', $auth);
  }

}
