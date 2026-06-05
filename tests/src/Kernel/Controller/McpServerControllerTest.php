<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Controller;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Drupal\Core\Routing\RouteMatch;
use Drupal\mcp_server\EventSubscriber\McpExceptionSubscriber;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;

/**
 * Kernel tests for McpServerController access control.
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerControllerTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
  }

  /**
   * Anonymous without permission → JSON-RPC 401 with WWW-Authenticate.
   */
  public function testAnonymousWithoutPermissionReturns401(): void {
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list'));

    $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    $this->assertStringContainsString('Bearer', $response->headers->get('WWW-Authenticate') ?? '');
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32001, $body['error']['code']);
  }

  /**
   * Authenticated without permission → JSON-RPC 403.
   */
  public function testAuthenticatedWithoutPermissionReturns403(): void {
    $this->setCurrentUser($this->createUser());

    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list'));

    $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32002, $body['error']['code']);
  }

  /**
   * McpAuthorizationDeniedException at httpStatus 401 → JSON-RPC -32001.
   */
  public function testMcpAuthorizationDeniedException401(): void {
    $event = $this->dispatchSubscriberException(
      new McpAuthorizationDeniedException('Authentication required', 401),
    );
    $response = $event->getResponse();
    $this->assertNotNull($response);
    $this->assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    $this->assertStringContainsString('Bearer', $response->headers->get('WWW-Authenticate') ?? '');
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32001, $body['error']['code']);
    $this->assertSame('Authentication required', $body['error']['message']);
  }

  /**
   * McpAuthorizationDeniedException at httpStatus 403 → JSON-RPC -32002.
   */
  public function testMcpAuthorizationDeniedException403(): void {
    $event = $this->dispatchSubscriberException(
      new McpAuthorizationDeniedException('insufficient_scope', 403),
    );
    $response = $event->getResponse();
    $this->assertNotNull($response);
    $this->assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    $body = json_decode($response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame(-32002, $body['error']['code']);
  }

  /**
   * Dispatches an ExceptionEvent through McpExceptionSubscriber.
   *
   * The exception path inside the SDK request lifecycle is hard to
   * exercise via http_kernel without mcp_server_oauth; this drives the
   * subscriber directly with a request whose `_route` matches the MCP
   * endpoint.
   */
  private function dispatchSubscriberException(\Throwable $throwable): ExceptionEvent {
    // Instantiate the subscriber directly with a stub RouteMatch so the
    // test exercises the throwable-to-response mapping without driving
    // the full http_kernel (which would need a session on the request).
    $subscriber = new McpExceptionSubscriber(
      $this->container->get('current_user'),
      new RouteMatch('mcp_server.handle', new Route('/_mcp')),
      $this->container->get('logger.channel.mcp_server'),
    );

    $event = new ExceptionEvent(
      $this->container->get('http_kernel'),
      Request::create('/_mcp', 'POST'),
      HttpKernelInterface::MAIN_REQUEST,
      $throwable,
    );
    $subscriber->onException($event);
    return $event;
  }

  /**
   * Builds a JSON-RPC POST request to the MCP endpoint.
   */
  private function buildJsonRpcRequest(string $method, array $params = [], ?string $sessionId = NULL): Request {
    $server = ['CONTENT_TYPE' => 'application/json'];
    if ($sessionId !== NULL) {
      $server['HTTP_MCP_SESSION_ID'] = $sessionId;
    }
    return Request::create('/mcp', 'POST', [], [], [], $server,
      json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], JSON_THROW_ON_ERROR),
    );
  }

}
