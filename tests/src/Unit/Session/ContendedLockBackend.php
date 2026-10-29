<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Session;

use Drupal\Core\Lock\LockBackendInterface;

/**
 * A lock that other requests hold, one after another, ahead of the caller.
 *
 * Each entry in the queue is how many seconds one request holds the lock.
 * When a holder releases, wait() reports the lock as free, as the real
 * backend does, but the next request in the queue takes it before the
 * caller's acquire() runs. The caller wins once the queue is empty.
 */
final class ContendedLockBackend implements LockBackendInterface {

  /**
   * Constructs a ContendedLockBackend.
   *
   * @param \Drupal\Tests\mcp_server\Unit\Session\FakeClock $clock
   *   The clock wait() advances.
   * @param list<int> $holds
   *   Seconds each request ahead of the caller holds the lock.
   */
  public function __construct(
    private readonly FakeClock $clock,
    private array $holds,
  ) {}

  /**
   * {@inheritdoc}
   *
   * @phpstan-pure
   */
  public function acquire($name, $timeout = 30.0): bool {
    return $this->holds === [];
  }

  /**
   * {@inheritdoc}
   */
  public function lockMayBeAvailable($name): bool {
    return $this->holds === [];
  }

  /**
   * {@inheritdoc}
   */
  public function wait($name, $delay = 30): bool {
    if ($this->holds === []) {
      return FALSE;
    }
    if ($this->holds[0] > $delay) {
      $this->holds[0] -= $delay;
      $this->clock->advance($delay);
      return TRUE;
    }
    $this->clock->advance(array_shift($this->holds));
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function release($name): void {}

  /**
   * {@inheritdoc}
   */
  public function releaseAll($lockId = NULL): void {}

  /**
   * {@inheritdoc}
   */
  public function getLockId(): string {
    return 'caller';
  }

}
