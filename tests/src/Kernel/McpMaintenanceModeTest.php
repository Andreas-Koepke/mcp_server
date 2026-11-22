<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\Core\Routing\RouteObjectInterface;
use Drupal\Core\Site\MaintenanceModeEvents;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;

/**
 * Tests the MCP answer in maintenance mode.
 *
 * A client must get something it can read, and the account behind the
 * token must not be logged out by core's user module.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpMaintenanceModeTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * A tool call gets a tool error, anything else a JSON-RPC error.
   */
  public function testMaintenanceAnswers(): void {
    $this->installEntitySchema('user');
    // The message's @site placeholder needs the site name.
    $this->installConfig(['system']);
    $this->config('system.maintenance')->set('message', 'Back in a minute.')->save();
    $this->setUpCurrentUser([], ['access mcp server']);

    $response = $this->dispatch(['jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => ['name' => 'any']]);
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame('60', $response->headers->get('Retry-After'));
    $this->assertSame([
      'jsonrpc' => '2.0',
      'id' => 7,
      'result' => [
        'content' => [['type' => 'text', 'text' => 'Back in a minute.']],
        'isError' => TRUE,
      ],
    ], json_decode((string) $response->getContent(), TRUE));

    $response = $this->dispatch(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);
    $this->assertSame(503, $response->getStatusCode());
    $this->assertSame('60', $response->headers->get('Retry-After'));
    $this->assertSame([
      'jsonrpc' => '2.0',
      'id' => 1,
      'error' => ['code' => -32000, 'message' => 'Back in a minute.'],
    ], json_decode((string) $response->getContent(), TRUE));

    // The user module's logout (-900) never ran.
    $this->assertTrue($this->container->get('current_user')->isAuthenticated());
  }

  /**
   * Dispatches the maintenance mode event for a request to the endpoint.
   */
  private function dispatch(array $message): Response {
    $request = Request::create('/mcp', 'POST', content: (string) json_encode($message));
    $request->attributes->set(RouteObjectInterface::ROUTE_NAME, 'mcp_server.handle');
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, new Route('/mcp'));
    $event = new RequestEvent($this->container->get('http_kernel'), $request, HttpKernelInterface::MAIN_REQUEST);
    $this->container->get('event_dispatcher')->dispatch($event, MaintenanceModeEvents::MAINTENANCE_MODE_REQUEST);
    $this->assertTrue($event->hasResponse());
    return $event->getResponse();
  }

}
