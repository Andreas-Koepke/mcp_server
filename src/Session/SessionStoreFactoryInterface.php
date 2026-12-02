<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\mcp_server\Entity\McpServer;
use Mcp\Server\Session\SessionStoreInterface;

/**
 * Builds the session store for each MCP server.
 *
 * Service mcp_server.session_store.factory. Decorate it to wrap or replace
 * the store a server is built with.
 */
interface SessionStoreFactoryInterface {

  /**
   * Gets the session store for a server.
   *
   * @param \Drupal\mcp_server\Entity\McpServer $server
   *   The MCP server.
   *
   * @return \Mcp\Server\Session\SessionStoreInterface
   *   The session store for the server.
   */
  public function get(McpServer $server): SessionStoreInterface;

  /**
   * Deletes all sessions for a server ID.
   *
   * @param string $id
   *   The machine name of the server whose sessions to delete.
   */
  public function deleteSessions(string $id): void;

}
