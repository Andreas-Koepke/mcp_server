<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\mcp_server\CompilerPass\McpCorsConfigPass;

/**
 * Service provider for MCP Server integration.
 *
 * Registers compiler passes needed by the module.
 */
final class McpServerServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    $container->addCompilerPass(new McpCorsConfigPass());
  }

}
