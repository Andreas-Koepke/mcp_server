<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\Core\Database\Connection;
use Drupal\Core\Lock\LockBackendInterface;
use Mcp\Exception\SessionLockTimeoutException;
use Mcp\Server\Session\SessionLockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Serializes the requests of one MCP session with Drupal's lock backend.
 *
 * The SDK holds the lock while it reads and saves a session, and releases it
 * while a tool waits for the client, so the client's answer gets in.
 *
 * A tool can suspend inside a database transaction. A release in that
 * transaction is invisible to other requests, and its rollback restores the
 * semaphore row. So the lock stays held until the transaction ends.
 */
final class LockBackendSessionLock implements SessionLockInterface {

  /**
   * Lock names whose release waits for the open transaction to end.
   *
   * @var array<string, true>
   */
  private array $releasesAfterTransaction = [];

  /**
   * Constructs a LockBackendSessionLock.
   *
   * @param \Drupal\Core\Lock\LockBackendInterface $lock
   *   The lock backend.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection, to detect an open transaction.
   */
  public function __construct(
    private readonly LockBackendInterface $lock,
    private readonly Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function acquire(Uuid $sessionId): void {
    $lock_name = self::lockName($sessionId);
    if ($this->stillHeld($lock_name) || $this->lock->acquire($lock_name)) {
      return;
    }

    $this->lock->wait($lock_name);
    if (!$this->lock->acquire($lock_name)) {
      throw new SessionLockTimeoutException(sprintf('Timed out waiting for the lock of session "%s".', $sessionId->toRfc4122()));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function tryAcquire(Uuid $sessionId): bool {
    $lock_name = self::lockName($sessionId);
    return $this->stillHeld($lock_name) || $this->lock->acquire($lock_name);
  }

  /**
   * {@inheritdoc}
   */
  public function release(Uuid $sessionId): void {
    $lock_name = self::lockName($sessionId);
    if ($this->database->inTransaction()) {
      $this->releasesAfterTransaction[$lock_name] = TRUE;
      return;
    }

    unset($this->releasesAfterTransaction[$lock_name]);
    $this->lock->release($lock_name);
  }

  /**
   * Whether a release deferred by a still open transaction keeps the lock.
   */
  private function stillHeld(string $lock_name): bool {
    return isset($this->releasesAfterTransaction[$lock_name])
      && $this->database->inTransaction();
  }

  /**
   * Builds the lock name for a session.
   *
   * @param \Symfony\Component\Uid\Uuid $session_id
   *   The session ID.
   *
   * @return string
   *   The lock name.
   */
  public static function lockName(Uuid $session_id): string {
    return 'mcp_session:' . hash('sha256', $session_id->toRfc4122());
  }

}
