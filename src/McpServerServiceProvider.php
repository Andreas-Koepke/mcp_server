<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Drupal\mcp_server\CompilerPass\McpCorsConfigPass;
use Mcp\Server\Transport\StreamableHttpTransport;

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

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container): void {
    // Since mcp/sdk 0.8 the transport applies ProtocolVersionMiddleware
    // itself, to handshake-era requests only. In the custom middleware list it
    // runs before the era is known and rejects every 2026-07-28 request, so
    // it stays only on mcp/sdk 0.7, which has no handshakeMiddleware().
    // @phpstan-ignore function.alreadyNarrowedType (false on mcp/sdk 0.7)
    if (method_exists(StreamableHttpTransport::class, 'handshakeMiddleware')
      && $container->hasDefinition('mcp_server.middleware.protocol_version')) {
      $container->removeDefinition('mcp_server.middleware.protocol_version');
    }
  }

}
