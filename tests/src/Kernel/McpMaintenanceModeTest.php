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
    // Core escapes the site name in the message; the client must get text.
    $this->installConfig(['system']);
    $this->config('system.site')->set('name', "Joe's Bikes & Co")->save();
    $this->config('system.maintenance')->set('message', '@site is back in a minute.')->save();
    $message = "Joe's Bikes & Co is back in a minute.";
    $this->setUpCurrentUser([], ['access mcp server']);

    $response = $this->dispatch('mcp_server.handle', [
      'jsonrpc' => '2.0',
      'id' => 7,
      'method' => 'tools/call',
      'params' => ['name' => 'any'],
    ])->getResponse();
    $this->assertSame(200, $response->getStatusCode());
    $this->assertSame('60', $response->headers->get('Retry-After'));
    $this->assertSame([
      'jsonrpc' => '2.0',
      'id' => 7,
      'result' => [
        'content' => [['type' => 'text', 'text' => $message]],
        'isError' => TRUE,
      ],
    ], json_decode((string) $response->getContent(), TRUE));

    $response = $this->dispatch('mcp_server.handle', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->getResponse();
    $this->assertSame(503, $response->getStatusCode());
    $this->assertSame('60', $response->headers->get('Retry-After'));
    $this->assertSame([
      'jsonrpc' => '2.0',
      'id' => 1,
      'error' => ['code' => -32000, 'message' => $message],
    ], json_decode((string) $response->getContent(), TRUE));

    // The user module's logout (-900) never ran.
    $this->assertTrue($this->container->get('current_user')->isAuthenticated());
  }

  /**
   * Requests to the rest of the site keep core's maintenance handling.
   */
  public function testOtherRoutesUntouched(): void {
    $this->installEntitySchema('user');
    $this->installConfig(['system']);
    $this->setUpCurrentUser([], ['access mcp server']);

    $this->dispatch('user.page', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);

    // The user module's logout (-900) ran, so nothing stopped the event.
    $this->assertFalse($this->container->get('current_user')->isAuthenticated());
  }

  /**
   * Dispatches the maintenance mode event for a request to a route.
   */
  private function dispatch(string $route_name, array $message): RequestEvent {
    $request = Request::create('/mcp', 'POST', content: (string) json_encode($message));
    $request->attributes->set(RouteObjectInterface::ROUTE_NAME, $route_name);
    $request->attributes->set(RouteObjectInterface::ROUTE_OBJECT, new Route('/mcp'));
    $event = new RequestEvent($this->container->get('http_kernel'), $request, HttpKernelInterface::MAIN_REQUEST);
    $this->container->get('event_dispatcher')->dispatch($event, MaintenanceModeEvents::MAINTENANCE_MODE_REQUEST);
    return $event;
  }

}
