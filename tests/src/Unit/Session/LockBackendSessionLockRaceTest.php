<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Session;

use Drupal\Core\Database\Connection;
use Drupal\mcp_server\Session\LockBackendSessionLock;
use Drupal\Tests\UnitTestCase;
use Mcp\Server\Exception\SessionLockTimeoutException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Uid\Uuid;

/**
 * Tests waiting for an MCP session lock that other requests also want.
 *
 * @group mcp_server
 */
#[CoversClass(LockBackendSessionLock::class)]
#[Group('mcp_server')]
final class LockBackendSessionLockRaceTest extends UnitTestCase {

  /**
   * The clock the lock waits on.
   */
  private FakeClock $clock;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->clock = new FakeClock();
  }

  /**
   * A free lock is taken without waiting.
   */
  public function testFreeLockIsTakenAtOnce(): void {
    $this->acquire([]);

    $this->assertSame(0.0, $this->clock->now);
  }

  /**
   * Losing the race to other waiters means waiting for them, not failing.
   */
  public function testLostRacesWaitForTheLock(): void {
    // The holder releases after 4 seconds, and a rival that was also waiting
    // takes the lock for 15 more before the caller gets it.
    $this->acquire([4, 15]);

    $this->assertSame(19.0, $this->clock->now);
  }

  /**
   * Lost races share one 30-second budget rather than restarting it.
   */
  public function testLostRacesShareOneBudget(): void {
    try {
      $this->acquire([4, 15, 20]);
      $this->fail('A lock that stays busy for 30 seconds must time out.');
    }
    catch (SessionLockTimeoutException) {
      $this->assertSame(30.0, $this->clock->now);
    }
  }

  /**
   * A single holder that keeps the lock past the budget times out.
   */
  public function testLongHoldTimesOut(): void {
    $this->expectException(SessionLockTimeoutException::class);

    $this->acquire([45]);
  }

  /**
   * Acquires a session lock held by the given queue of other requests.
   *
   * @param list<int> $holds
   *   Seconds each request ahead of the caller holds the lock.
   */
  private function acquire(array $holds): void {
    $database = $this->createMock(Connection::class);
    $database->method('inTransaction')->willReturn(FALSE);
    $lock = new ContendedLockBackend($this->clock, $holds);
    (new LockBackendSessionLock($lock, $database, $this->clock))->acquire(Uuid::v4());
  }

}
