<?php

declare(strict_types=1);

namespace Drupal\mcp_server\EventSubscriber;

use Drupal\Component\Render\PlainTextOutput;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Site\MaintenanceModeEvents;
use Drupal\Core\Site\MaintenanceModeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Answers MCP requests in maintenance mode with MCP, not core's HTML page.
 *
 * Without it, a client calling /mcp during a deploy gets core's 503 HTML
 * page, which it can't read, so the agent can't tell its user the site is
 * back in a minute; and core's user module logs out the account behind the
 * token (MAINTENANCE_MODE_REQUEST at -900), which also ends any session
 * the client holds. Core's JSON:API does the same for its requests
 * (JsonapiMaintenanceModeSubscriber, -800): setting the response stops the
 * event, so neither the logout nor the HTML page runs.
 *
 * A tool call gets a tool result with isError, which clients show to the
 * model, so it can pass the site's maintenance message on to the user.
 * Every other request gets a JSON-RPC error with the same message. Both
 * carry Retry-After.
 */
final class McpMaintenanceModeSubscriber implements EventSubscriberInterface {

  /**
   * Seconds after which a client may try again.
   */
  private const RETRY_AFTER = 60;

  /**
   * JSON-RPC server error code for "temporarily unavailable".
   */
  private const UNAVAILABLE = -32000;

  public function __construct(
    private readonly MaintenanceModeInterface $maintenanceMode,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      MaintenanceModeEvents::MAINTENANCE_MODE_REQUEST => ['onMaintenanceModeRequest', -800],
    ];
  }

  /**
   * Sets an MCP response for requests to the MCP endpoint.
   */
  public function onMaintenanceModeRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    if (RouteMatch::createFromRequest($request)->getRouteName() !== 'mcp_server.handle') {
      return;
    }
    // The message is HTML with an escaped site name; the client wants text.
    $message = PlainTextOutput::renderFromHtml($this->maintenanceMode->getSiteMaintenanceMessage());
    $data = json_decode($request->getContent(), TRUE);
    $id = is_array($data) ? ($data['id'] ?? NULL) : NULL;

    if (is_array($data) && ($data['method'] ?? NULL) === 'tools/call' && $id !== NULL) {
      $response = new JsonResponse([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => [
          'content' => [['type' => 'text', 'text' => $message]],
          'isError' => TRUE,
        ],
      ]);
    }
    else {
      $response = new JsonResponse([
        'jsonrpc' => '2.0',
        'id' => $id,
        'error' => ['code' => self::UNAVAILABLE, 'message' => $message],
      ], 503);
    }
    $response->headers->set('Retry-After', (string) self::RETRY_AFTER);
    $event->setResponse($response);
  }

}
