<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resolver;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\mcp_server\Entity\McpServer;

/**
 * Resolves to the server named by mcp_server.settings:default_server.
 *
 * Registered at the lowest priority so any other resolver wins when it has
 * an opinion.
 */
final class DefaultServerResolver implements ServerResolverInterface {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function resolve(): ?McpServer {
    $id = $this->configFactory->get('mcp_server.settings')->get('default_server');
    if (!is_string($id) || $id === '') {
      return NULL;
    }

    $server = $this->entityTypeManager->getStorage('mcp_server')->load($id);

    return $server instanceof McpServer && $server->status() ? $server : NULL;
  }

}
