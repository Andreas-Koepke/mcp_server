<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Transport;

use Drupal\Core\Lock\LockAcquiringException;
use Drupal\Core\Lock\LockBackendInterface;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Server\Transport\StreamableHttpTransport;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Streamable HTTP transport that can lock the session per write.
 *
 * While a tool waits on the client, for example in ClientGateway::elicit(),
 * the SDK's SSE loop polls the session for the answer, and the client sends
 * that answer as another POST on the same session. If the stream held the
 * session lock until it ended, the answer would wait for the lock lease to
 * expire. After lockSessionPerWrite(), this transport takes the lock only
 * around the loop's own session read-modify-writes, so the answer gets in
 * between polls.
 *
 * Skipping the lock for answer-only POSTs would not be enough: the SDK saves
 * the session as one blob, so an unlocked write can drop the loop's outgoing
 * queue or the loop can drop the answer.
 *
 * This class overrides protected SDK hooks, which can change in any mcp/sdk
 * minor.
 *
 * @internal
 */
final class SessionLockingStreamableHttpTransport extends StreamableHttpTransport {

  /**
   * The session lock taken per write, or NULL while the caller holds it.
   */
  private ?string $lockName = NULL;

  /**
   * Constructs a SessionLockingStreamableHttpTransport.
   *
   * @param \Psr\Http\Message\ServerRequestInterface $request
   *   The PSR-7 request.
   * @param \Psr\Http\Message\ResponseFactoryInterface $responseFactory
   *   The PSR-17 response factory.
   * @param \Psr\Http\Message\StreamFactoryInterface $streamFactory
   *   The PSR-17 stream factory.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger.
   * @param iterable<\Psr\Http\Server\MiddlewareInterface> $middleware
   *   The transport middleware.
   * @param \Drupal\Core\Lock\LockBackendInterface $lock
   *   The lock backend.
   */
  public function __construct(
    ServerRequestInterface $request,
    ResponseFactoryInterface $responseFactory,
    StreamFactoryInterface $streamFactory,
    LoggerInterface $logger,
    iterable $middleware,
    private readonly LockBackendInterface $lock,
  ) {
    parent::__construct(
      $request,
      $responseFactory,
      $streamFactory,
      logger: $logger,
      middleware: $middleware,
    );
  }

  /**
   * Takes the given session lock around each session write from now on.
   *
   * The caller releases its own hold on the lock after calling this.
   *
   * @param string $lock_name
   *   The session lock name.
   */
  public function lockSessionPerWrite(string $lock_name): void {
    $this->lockName = $lock_name;
  }

  /**
   * {@inheritdoc}
   *
   * The SDK consumes the queue, a session read-modify-write.
   */
  protected function getOutgoingMessages(?Uuid $sessionId): array {
    return $this->locked(fn (): array => parent::getOutgoingMessages($sessionId));
  }

  /**
   * {@inheritdoc}
   *
   * The SDK consumes a stored answer, a session read-modify-write.
   */
  protected function checkForResponse(int $requestId, ?Uuid $sessionId): Response|Error|null {
    return $this->locked(fn (): Response|Error|null => parent::checkForResponse($requestId, $sessionId));
  }

  /**
   * {@inheritdoc}
   *
   * The SDK queues the yielded message, a session read-modify-write.
   */
  protected function handleFiberYield(mixed $yielded, ?Uuid $sessionId): void {
    $this->locked(fn () => parent::handleFiberYield($yielded, $sessionId));
  }

  /**
   * Runs an operation under the session lock once per-write locking is on.
   *
   * @param callable(): T $operation
   *   The session operation.
   *
   * @return T
   *   The operation's result.
   *
   * @template T
   */
  private function locked(callable $operation): mixed {
    if ($this->lockName === NULL) {
      return $operation();
    }

    if (!$this->lock->acquire($this->lockName)) {
      $this->lock->wait($this->lockName);
      if (!$this->lock->acquire($this->lockName)) {
        throw new LockAcquiringException('MCP session lock timeout');
      }
    }

    try {
      return $operation();
    }
    finally {
      $this->lock->release($this->lockName);
    }
  }

}
