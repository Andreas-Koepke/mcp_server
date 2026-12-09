<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Session;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Lock\LockBackendInterface;
use Mcp\Server\Exception\SessionLockTimeoutException;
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
 *
 * LockBackendInterface::wait() returns as soon as the lock looks free, and
 * another request waiting on the same session can take it first. Clients
 * send several requests on one session at once, so a lost race waits again
 * instead of failing. All waits share one budget of WAIT_SECONDS.
 *
 * @internal
 */
final class LockBackendSessionLock implements SessionLockInterface {

  /**
   * Seconds acquire() waits for the lock in total, across every lost race.
   *
   * The same as the default delay of LockBackendInterface::wait(), so a
   * request never waits longer than one plain wait() would.
   */
  private const WAIT_SECONDS = 30;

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
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service, to track the wait budget.
   */
  public function __construct(
    private readonly LockBackendInterface $lock,
    private readonly Connection $database,
    private readonly TimeInterface $time,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function acquire(Uuid $sessionId): void {
    $lock_name = self::lockName($sessionId);
    if ($this->stillHeld($lock_name)) {
      return;
    }

    $deadline = $this->time->getCurrentMicroTime() + self::WAIT_SECONDS;
    while (!$this->lock->acquire($lock_name)) {
      // wait() takes whole seconds, so round up rather than end early.
      $seconds_left = (int) ceil($deadline - $this->time->getCurrentMicroTime());
      if ($seconds_left <= 0) {
        throw $this->timeoutException($sessionId);
      }
      // TRUE means the lock stayed held for all of $seconds_left. FALSE means
      // it looked free, but another request may have taken it first, which
      // the next acquire() finds out.
      if ($this->lock->wait($lock_name, $seconds_left)) {
        throw $this->timeoutException($sessionId);
      }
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
   * Builds the exception for a lock that stayed busy for the whole budget.
   */
  private function timeoutException(Uuid $session_id): SessionLockTimeoutException {
    return new SessionLockTimeoutException(sprintf('Timed out after %d seconds waiting for the lock of session "%s".', self::WAIT_SECONDS, $session_id->toRfc4122()));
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
