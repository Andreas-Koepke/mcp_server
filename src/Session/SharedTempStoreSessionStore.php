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
 * Owner semantics: the owner is the numeric ID of the user performing the
 * operation, resolved on every call rather than once at construction. This
 * service is shared and built before any request or Drush command runs, so a
 * constructor-time lookup would record whoever was current at container build
 * time, not the account an entry point later switched to. For anonymous
 * transports the owner is 0. Ownership only affects setIfOwner()-style
 * methods; this class uses unconditional get/set/delete so ownership is
 * informational only. Session-key uniqueness is guaranteed by the opaque UUID
 * keys from the SDK.
 *
 * @internal
 */
final class SharedTempStoreSessionStore implements SessionStoreInterface {

  private const COLLECTION = 'mcp_sessions';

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
  ) {}

  /**
   * Opens the mcp_sessions collection owned by the current user.
   *
   * SharedTempStoreFactory::get() does not cache instances, so asking for the
   * store per operation is cheap and keeps the owner in step with account
   * switches made after this service was constructed.
   */
  private function store(): SharedTempStore {
    return $this->tempStoreFactory->get(
      self::COLLECTION,
      (int) $this->currentUser->id(),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function exists(Uuid $id): bool {
    try {
      return $this->store()->get($id->toRfc4122()) !== NULL;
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
      $value = $this->store()->get($id->toRfc4122());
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
      $this->store()->set($id->toRfc4122(), $data);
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
      $exists = $this->store()->get($key) !== NULL;
      $this->store()->delete($key);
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
