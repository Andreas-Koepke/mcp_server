<?php

declare(strict_types=1);

namespace Drupal\mcp_server_test\Resolver;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Resolver\ServerResolverInterface;

/**
 * Resolves to whichever server a test named in state; inert otherwise.
 */
final class TestServerResolver implements ServerResolverInterface {

  public const STATE_KEY = 'mcp_server_test.resolve_server';

  public function __construct(
    private readonly StateInterface $state,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function resolve(): ?McpServer {
    $id = $this->state->get(self::STATE_KEY);
    if (!is_string($id)) {
      return NULL;
    }

    $server = $this->entityTypeManager->getStorage('mcp_server')->load($id);

    return $server instanceof McpServer ? $server : NULL;
  }

}
