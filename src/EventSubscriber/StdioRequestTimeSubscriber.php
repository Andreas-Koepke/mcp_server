<?php

declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Mcp\Server\Event\RequestEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Gives every JSON-RPC request of a stdio session its own request time.
 *
 * `drush mcp:server` is one PHP process for the whole client session, and
 * core reads the request time from the request the process started with. So
 * every write a session makes, such as an entity's changed time or a
 * revision's creation time, would carry the time the client connected.
 *
 * Over HTTP every message is a request of its own, so the PHP_SAPI check
 * leaves its time alone.
 */
final class StdioRequestTimeSubscriber implements EventSubscriberInterface {

  /**
   * Constructs a StdioRequestTimeSubscriber.
   *
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   The request stack core's time service reads the request time from.
   */
  public function __construct(
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run first, so other listeners already see the new time.
    return [RequestEvent::class => ['onRequest', 1000]];
  }

  /**
   * Sets the request time to now.
   */
  public function onRequest(RequestEvent $event): void {
    if (PHP_SAPI !== 'cli') {
      return;
    }
    $now = microtime(TRUE);
    $this->requestStack->getCurrentRequest()?->server->add([
      'REQUEST_TIME' => (int) $now,
      'REQUEST_TIME_FLOAT' => $now,
    ]);
    // Core's time service falls back to $_SERVER without a request.
    $_SERVER['REQUEST_TIME'] = (int) $now;
    $_SERVER['REQUEST_TIME_FLOAT'] = $now;
  }

}
