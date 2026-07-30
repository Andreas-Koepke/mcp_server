<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\TempStore\SharedTempStore;
use Drupal\Core\TempStore\SharedTempStoreFactory;
use Mcp\Server\Session\SessionStoreInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * SharedTempStore-backed session store for MCP Server.
 *
 * Delegates all persistence to Drupal core's expirable key-value store via
 * SharedTempStore (collection: mcp_sessions). TTL is the SharedTempStore
 * factory default (1 week in Drupal 11.x) and is not module-configurable.
 * Garbage collection is handled automatically by system_cron() via the
 * keyvalue.expirable subsystem — gc() is intentionally a no-op here.
 *
 * Owner semantics: the owner is set to the current user's numeric ID.
 * For anonymous/STDIO transports this resolves to 0. Ownership only affects
 * setIfOwner()-style methods; this class uses unconditional get/set/delete so
 * ownership is informational only. Session-key uniqueness is guaranteed by
 * the opaque UUID keys from the SDK.
 */
final class SharedTempStoreSessionStore implements SessionStoreInterface {

  /**
   * The underlying SharedTempStore instance for the mcp_sessions collection.
   */
  private readonly SharedTempStore $store;

  /**
   * Prefix applied to every session key, namespacing sessions per server.
   *
   * Empty for the service instance; forServer() clones set "{id}:". Without
   * this, a session initialized against one MCP server entity could be
   * resumed against another, defeating per-server security boundaries.
   */
  private string $keyPrefix = '';

  /**
   * Constructs a SharedTempStoreSessionStore.
   *
   * @param \Drupal\Core\TempStore\SharedTempStoreFactory $tempStoreFactory
   *   The shared tempstore factory.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user account proxy.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   */
  public function __construct(
    private readonly SharedTempStoreFactory $tempStoreFactory,
    private readonly AccountProxyInterface $currentUser,
    private readonly LoggerInterface $logger,
  ) {
    $this->store = $this->tempStoreFactory->get(
      'mcp_sessions',
      (int) $this->currentUser->id()
    );
  }

  /**
   * Returns a store whose sessions are namespaced to the given server.
   *
   * @param string $server_id
   *   The MCP server entity ID.
   */
  public function forServer(string $server_id): self {
    $clone = clone $this;
    $clone->keyPrefix = $server_id . ':';
    return $clone;
  }

  /**
   * Builds the storage key for a session UUID.
   */
  private function key(Uuid $id): string {
    return $this->keyPrefix . $id->toRfc4122();
  }

  /**
   * {@inheritdoc}
   */
  public function exists(Uuid $id): bool {
    try {
      return $this->store->get($this->key($id)) !== NULL;
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to check session existence: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function read(Uuid $id): string|false {
    try {
      $value = $this->store->get($this->key($id));
      return is_string($value) ? $value : FALSE;
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to read session: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function write(Uuid $id, string $data): bool {
    try {
      $this->store->set($this->key($id), $data);
      return TRUE;
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to write session: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function destroy(Uuid $id): bool {
    try {
      $key = $this->key($id);
      $exists = $this->store->get($key) !== NULL;
      $this->store->delete($key);
      return $exists;
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to destroy session: @message', [
        '@message' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   *
   * Garbage collection is handled automatically by system_cron() running the
   * keyvalue.expirable subsystem. Nothing to do here.
   */
  public function gc(): array {
    return [];
  }

}
