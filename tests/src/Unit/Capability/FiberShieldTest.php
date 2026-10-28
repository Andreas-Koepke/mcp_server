<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Capability;

use Drupal\Core\Utility\FiberResumeType;
use Drupal\mcp_server\Capability\FiberShield;
use Drupal\Tests\UnitTestCase;
use Mcp\Schema\Notification\InitializedNotification;
use Mcp\Schema\Request\PingRequest;
use Mcp\Server\Suspension\NotificationSuspension;
use Mcp\Server\Suspension\RequestSuspension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests FiberShield keeps Drupal's suspends inside and passes gateway calls up.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(FiberShield::class)]
final class FiberShieldTest extends UnitTestCase {

  /**
   * A suspend meant for Drupal's scheduling never reaches the caller's fiber.
   *
   * The payloads match what core yields: the renderer and entity storage
   * suspend with FiberResumeType::Immediate, and the theme registry suspends
   * with no value while it builds on a cold cache.
   *
   * @dataProvider drupalSuspendPayloads
   */
  #[DataProvider('drupalSuspendPayloads')]
  public function testDrupalSuspendsResumeInPlace(mixed $payload): void {
    $outer = new \Fiber(static fn (): mixed => FiberShield::run(
      static function () use ($payload): string {
        \Fiber::suspend($payload);
        \Fiber::suspend($payload);
        return 'rendered';
      },
    ));

    $yielded_to_caller = $outer->start();

    $this->assertTrue($outer->isTerminated());
    $this->assertNull($yielded_to_caller);
    $this->assertSame('rendered', $outer->getReturn());
  }

  /**
   * Provides the suspend payloads Drupal core uses.
   *
   * @return array<string, array{mixed}>
   *   The payloads, keyed by where core yields them.
   */
  public static function drupalSuspendPayloads(): array {
    $payloads = [
      'theme registry' => [NULL],
      'array without a type key' => [['not' => 'an operation']],
    ];
    // Drupal 10 has no FiberResumeType.
    if (enum_exists(FiberResumeType::class)) {
      $payloads['renderer and entity storage'] = [FiberResumeType::Immediate];
    }
    return $payloads;
  }

  /**
   * A ClientGateway operation reaches the SDK and the answer comes back.
   */
  public function testGatewayOperationPassesThrough(): void {
    $operation = new RequestSuspension(new PingRequest(), 'session');
    $outer = new \Fiber(static fn (): mixed => FiberShield::run(
      static fn (): mixed => \Fiber::suspend($operation),
    ));

    $yielded_to_sdk = $outer->start();
    $this->assertSame($operation, $yielded_to_sdk);

    $outer->resume('client answer');
    $this->assertTrue($outer->isTerminated());
    $this->assertSame('client answer', $outer->getReturn());
  }

  /**
   * Drupal suspends mixed with a gateway operation all resolve in order.
   */
  public function testDrupalSuspendsAroundGatewayOperation(): void {
    $operation = new NotificationSuspension(new InitializedNotification(), 'session');
    $outer = new \Fiber(static fn (): mixed => FiberShield::run(
      static function () use ($operation): array {
        \Fiber::suspend();
        $answer = \Fiber::suspend($operation);
        \Fiber::suspend();
        return ['answer' => $answer];
      },
    ));

    $this->assertSame($operation, $outer->start());
    $outer->resume('acknowledged');
    $this->assertSame(['answer' => 'acknowledged'], $outer->getReturn());
  }

  /**
   * Outside any fiber, a handler that never suspends returns directly.
   */
  public function testReturnsResultWithoutSuspending(): void {
    $this->assertSame(42, FiberShield::run(static fn (): int => 42));
  }

}
