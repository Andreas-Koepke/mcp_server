<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Resolver;

use Drupal\mcp_server\Entity\McpServer;

/**
 * Chooses which MCP server answers at the base path.
 *
 * Resolvers take no arguments: anything they need (current user, request,
 * state) comes through their own constructor. Return NULL to pass; the chain
 * moves on to the next resolver.
 */
interface ServerResolverInterface {

  /**
   * Resolves the server for the current request.
   *
   * @return \Drupal\mcp_server\Entity\McpServer|null
   *   An enabled server, or NULL when this resolver has no opinion.
   */
  public function resolve(): ?McpServer;

}
