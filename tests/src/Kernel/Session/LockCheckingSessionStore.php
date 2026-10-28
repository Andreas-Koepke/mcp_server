<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\Core\Lock\LockBackendInterface;
use Drupal\mcp_server\Session\LockBackendSessionLock;
use Mcp\Server\Session\SessionStoreInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Counts the session writes made without the session lock.
 *
 * It can also run another request between a read and the write after it.
 */
final class LockCheckingSessionStore implements SessionStoreInterface {

  /**
   * The number of writes made while the session lock was free.
   */
  public int $unlockedWrites = 0;

  /**
   * Runs once, right after the next read.
   */
  public ?\Closure $afterNextRead = NULL;

  /**
   * Constructs a LockCheckingSessionStore.
   *
   * @param \Mcp\Server\Session\SessionStoreInterface $inner
   *   The session store that keeps the data.
   * @param \Drupal\Core\Lock\LockBackendInterface $lock
   *   The lock backend LockBackendSessionLock uses.
   */
  public function __construct(
    private readonly SessionStoreInterface $inner,
    private readonly LockBackendInterface $lock,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function exists(Uuid $id): bool {
    return $this->inner->exists($id);
  }

  /**
   * {@inheritdoc}
   */
  public function read(Uuid $id): string|false {
    $data = $this->inner->read($id);
    $after_read = $this->afterNextRead;
    $this->afterNextRead = NULL;
    if ($after_read !== NULL) {
      $after_read();
    }
    return $data;
  }

  /**
   * {@inheritdoc}
   */
  public function write(Uuid $id, string $data): bool {
    if ($this->lock->lockMayBeAvailable(LockBackendSessionLock::lockName($id))) {
      $this->unlockedWrites++;
    }
    return $this->inner->write($id, $data);
  }

  /**
   * {@inheritdoc}
   */
  public function destroy(Uuid $id): bool {
    return $this->inner->destroy($id);
  }

  /**
   * {@inheritdoc}
   */
  public function gc(): array {
    return $this->inner->gc();
  }

}
