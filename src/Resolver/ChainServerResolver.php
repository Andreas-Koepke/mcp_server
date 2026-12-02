<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resolver;

use Drupal\mcp_server\Entity\McpServer;

/**
 * Runs tagged server resolvers in priority order and returns the first hit.
 *
 * Services tagged mcp_server.server_resolver are collected here. Higher
 * priority runs first; DefaultServerResolver sits at the bottom so a site
 * only needs a resolver when it wants something other than the default.
 */
final class ChainServerResolver implements ServerResolverInterface {

  /**
   * Resolvers keyed by priority, insertion order within a priority.
   *
   * @var array<int, list<\Drupal\mcp_server\Resolver\ServerResolverInterface>>
   */
  private array $resolvers = [];

  /**
   * Adds a resolver to the chain.
   *
   * Called by the service collector for every mcp_server.server_resolver
   * tagged service, with the tag's priority.
   */
  public function addResolver(ServerResolverInterface $resolver, int $priority = 0): void {
    $this->resolvers[$priority][] = $resolver;
  }

  /**
   * {@inheritdoc}
   */
  public function resolve(): ?McpServer {
    krsort($this->resolvers);
    foreach ($this->resolvers as $resolvers) {
      foreach ($resolvers as $resolver) {
        $server = $resolver->resolve();
        if ($server instanceof McpServer && $server->status()) {
          return $server;
        }
      }
    }

    return NULL;
  }

}
