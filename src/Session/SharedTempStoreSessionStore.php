<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\Core\TempStore\SharedTempStore;
use Mcp\Server\Session\SessionStoreInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * SharedTempStore-backed session store for MCP Server.
 *
 * Delegates all persistence to Drupal core's expirable key-value store via
 * SharedTempStore, one mcp_sessions.<server id> collection per server (see
 * SessionStoreFactory). TTL is the SharedTempStore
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
   * Constructs a session store over one SharedTempStore collection.
   *
   * Use SessionStoreFactory to get the store for a server; it owns the
   * collection naming.
   */
  public function __construct(
    private readonly SharedTempStore $store,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function exists(Uuid $id): bool {
    try {
      return $this->store->get($id->toRfc4122()) !== NULL;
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
      $value = $this->store->get($id->toRfc4122());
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
      $this->store->set($id->toRfc4122(), $data);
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
      $key = $id->toRfc4122();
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
