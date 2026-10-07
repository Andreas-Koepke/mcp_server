<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Capability;

use Mcp\Server\Suspension\NotificationSuspension;
use Mcp\Server\Suspension\RequestSuspension;

/**
 * Runs SDK dispatch in a fiber of its own so Drupal's suspends stay inside.
 *
 * The SDK runs every request handler in a fiber and reads each suspension as
 * a ClientGateway operation addressed to the client. Fibers are process-wide,
 * so when Drupal suspends the running fiber for its own scheduling, such as
 * EntityStorageBase::loadMultiple() yielding FiberResumeType::Immediate, the
 * SDK sees a payload it does not recognize. The request is then answered as
 * text/event-stream instead of application/json, so a JSON-only client never
 * reads the result, the SDK logs "Fiber yielded unexpected payload" once per
 * suspension, and on STDIO a client that closes stdin before the loop has
 * driven the handler to completion loses the response.
 *
 * Upstream declined to shield handlers (php-sdk#505), so this module does.
 * Every dispatch path that can run Drupal code goes through run(): the
 * reference handler for tools, prompts and resources, and the completion
 * providers, which the SDK calls directly.
 *
 * @internal
 */
final class FiberShield {

  /**
   * Runs a callable in its own fiber and returns its result.
   *
   * A RequestSuspension or NotificationSuspension is a ClientGateway
   * operation: it is re-yielded to the SDK and the peer's answer is handed
   * back to the callable. Anything else has no protocol meaning, and there is
   * no scheduler to run meanwhile, so the callable is resumed on the spot,
   * which is what Drupal's FiberResumeType::Immediate asks for.
   *
   * @param callable(): mixed $callable
   *   The dispatch to shield.
   *
   * @return mixed
   *   The callable's return value.
   */
  public static function run(callable $callable): mixed {
    $fiber = new \Fiber($callable);
    $yielded = $fiber->start();

    while (!$fiber->isTerminated()) {
      $yielded = $yielded instanceof RequestSuspension || $yielded instanceof NotificationSuspension
        ? $fiber->resume(\Fiber::suspend($yielded))
        : $fiber->resume();
    }

    return $fiber->getReturn();
  }

}
