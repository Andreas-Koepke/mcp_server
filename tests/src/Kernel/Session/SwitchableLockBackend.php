<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\Core\Lock\LockBackendInterface;

/**
 * Forwards to a lock backend the test can swap between requests.
 *
 * Swapping in a backend with another owner makes the next request act like
 * one served by another PHP process.
 */
final class SwitchableLockBackend implements LockBackendInterface {

  /**
   * Constructs a SwitchableLockBackend.
   *
   * @param \Drupal\Core\Lock\LockBackendInterface $inner
   *   The lock backend calls are forwarded to.
   */
  public function __construct(
    public LockBackendInterface $inner,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function acquire($name, $timeout = 30.0) {
    return $this->inner->acquire($name, $timeout);
  }

  /**
   * {@inheritdoc}
   */
  public function lockMayBeAvailable($name) {
    return $this->inner->lockMayBeAvailable($name);
  }

  /**
   * {@inheritdoc}
   */
  public function wait($name, $delay = 30) {
    return $this->inner->wait($name, $delay);
  }

  /**
   * {@inheritdoc}
   */
  public function release($name) {
    $this->inner->release($name);
  }

  /**
   * {@inheritdoc}
   */
  public function releaseAll($lock_id = NULL) {
    $this->inner->releaseAll($lock_id);
  }

  /**
   * {@inheritdoc}
   */
  public function getLockId() {
    return $this->inner->getLockId();
  }

}
