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

  /**
   * Prefix for per-server session collections.
   *
   * McpServer::postDelete()/postSave() delete a server's collection through
   * this constant, so the naming lives in exactly one place.
   */
  public const COLLECTION_PREFIX = 'mcp_sessions.';

  public function __construct(
    private readonly SharedTempStoreFactory $tempStoreFactory,
    private readonly AccountProxyInterface $currentUser,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Gets the session store for a server.
   *
   * The store resolves its SharedTempStore per operation so the recorded
   * owner follows account switches made after this call.
   */
  public function get(McpServer $server): SessionStoreInterface {
    return new SharedTempStoreSessionStore(
      $this->tempStoreFactory,
      self::COLLECTION_PREFIX . $server->id(),
      $this->currentUser,
      $this->logger,
    );
  }

}
