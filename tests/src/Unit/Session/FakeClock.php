<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Session;

use Drupal\Component\Datetime\TimeInterface;

/**
 * A clock that only moves when a test advances it.
 */
final class FakeClock implements TimeInterface {

  /**
   * Seconds since the clock started.
   */
  public float $now = 0.0;

  /**
   * Moves the clock forward.
   */
  public function advance(float $seconds): void {
    $this->now += $seconds;
  }

  /**
   * {@inheritdoc}
   */
  public function getRequestTime(): int {
    return (int) $this->now;
  }

  /**
   * {@inheritdoc}
   */
  public function getRequestMicroTime(): float {
    return $this->now;
  }

  /**
   * {@inheritdoc}
   */
  public function getCurrentTime(): int {
    return (int) $this->now;
  }

  /**
   * {@inheritdoc}
   */
  public function getCurrentMicroTime(): float {
    return $this->now;
  }

}
