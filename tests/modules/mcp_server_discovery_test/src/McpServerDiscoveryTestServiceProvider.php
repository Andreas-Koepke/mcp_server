<?php

declare(strict_types=1);

namespace Drupal\mcp_server_discovery_test;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;

/**
 * Registers this module's SDK attribute tools with the server factory.
 *
 * This is the documented addDiscovery() consumer pattern from
 * McpServerFactory; the fixture exists so a kernel test can pin what that
 * extension point does and does not gate.
 */
final class McpServerDiscoveryTestServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    if ($container->hasDefinition('mcp_server.server.factory')) {
      $container->getDefinition('mcp_server.server.factory')
        ->addMethodCall('addDiscovery', [dirname(__DIR__), ['src/Sdk']]);
    }
  }

}
