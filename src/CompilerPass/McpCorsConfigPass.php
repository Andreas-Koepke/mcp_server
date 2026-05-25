<?php

declare(strict_types=1);

namespace Drupal\mcp_server\CompilerPass;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Modifies CORS configuration to support browser-based MCP clients.
 *
 * This enables browser-based MCP clients such as MCP Inspector to connect
 * to the MCP server by ensuring the MCP-specific request headers and POST
 * method are allowed by Drupal's CORS configuration.
 */
final class McpCorsConfigPass implements CompilerPassInterface {

  /**
   * {@inheritdoc}
   */
  public function process(ContainerBuilder $container): void {
    if (!$container->hasParameter('cors.config')) {
      return;
    }

    $config = $container->getParameter('cors.config');

    // Add methods required by the MCP Streamable HTTP spec.
    $config['allowedMethods'] = array_unique(array_merge(
      $config['allowedMethods'] ?? [],
      ['GET', 'POST', 'DELETE', 'OPTIONS']
    ));

    // Add MCP-specific headers.
    $config['allowedHeaders'] = array_unique(array_merge(
      $config['allowedHeaders'] ?? [],
      ['content-type', 'mcp-protocol-version', 'mcp-session-id']
    ));

    $container->setParameter('cors.config', $config);
  }

}
