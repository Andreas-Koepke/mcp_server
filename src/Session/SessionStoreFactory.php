<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\TempStore\SharedTempStoreFactory;
use Drupal\mcp_server\Entity\McpServer;
use Mcp\Server\Session\SessionStoreInterface;
use Psr\Log\LoggerInterface;

/**
 * Builds one session store per MCP server.
 *
 * Each server gets its own SharedTempStore collection, mcp_sessions.<id>, so
 * a session ID issued by one server cannot resume against another with a
 * different tool set.
 */
final class SessionStoreFactory {

  public function __construct(
    private readonly SharedTempStoreFactory $tempStoreFactory,
    private readonly AccountProxyInterface $currentUser,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Gets the session store for a server.
   */
  public function get(McpServer $server): SessionStoreInterface {
    $store = $this->tempStoreFactory->get(
      'mcp_sessions.' . $server->id(),
      (int) $this->currentUser->id(),
    );

    return new SharedTempStoreSessionStore($store, $this->logger);
  }

}
