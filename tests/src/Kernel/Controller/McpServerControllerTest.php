<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Controller;

use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\mcp_server\EventSubscriber\McpExceptionSubscriber;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;

/**
 * Kernel tests for McpServerController access control and session locking.
 */
#[Group('mcp_server')]
#[CoversClass(McpServerController::class)]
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
   * Exercises session concurrency lock behavior.
   */
  public function testLockBehavior(): void {
    // Lock timeout: a session request whose lock never frees throws 503.
    $mockLock = $this->createMock(LockBackendInterface::class);
    $mockLock->method('acquire')
      ->willReturnCallback(static fn(string $name): bool => !str_starts_with($name, 'mcp_session:'));
    $mockLock->method('wait')->willReturn(TRUE);
    $this->container->set('lock', $mockLock);

    // Call the controller directly: a 5xx routed through the kernel is logged
    // at error level, which the test error handler escalates. The controller's
    // job is to throw the right exception; rendering it is the framework's.
    $request = $this->buildJsonRpcRequest(
      'tools/list',
      [],
      '550e8400-e29b-41d4-a716-446655440000',
    );
    $controller = McpServerController::create($this->container);
    $psr_request = $this->container->get('psr7.http_message_factory')->createRequest($request);
    try {
      $controller->handle($request, $psr_request);
      $this->fail('Expected a ServiceUnavailableHttpException on lock timeout.');
    }
    catch (ServiceUnavailableHttpException $e) {
      $this->assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $e->getStatusCode());
      $this->assertSame(1, $e->getHeaders()['Retry-After']);
    }

    // Skip lock: initialize carries no Mcp-Session-Id, so the lock is never
    // attempted. The mock still rejects mcp_session: keys — a 503 would mean it
    // was tried. Grant the endpoint permission so the request reaches the
    // controller instead of the access layer.
    $this->setUpCurrentUser([], ['access default mcp server']);
    $mockLock = $this->createMock(LockBackendInterface::class);
    $mockLock->method('acquire')
      ->willReturnCallback(static fn(string $name): bool => !str_starts_with($name, 'mcp_session:'));
    $this->container->set('lock', $mockLock);

    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2024-11-05',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]));
    $this->assertSame(200, $response->getStatusCode());
    $this->assertNotEmpty($response->headers->get('Mcp-Session-Id'));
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
    $subscriber = new McpExceptionSubscriber(
      $this->container->get('current_user'),
      new RouteMatch('mcp_server.handle', new Route('/mcp')),
      $this->container->get('logger.channel.mcp_server'),
    );

    $event = new ExceptionEvent(
      $this->container->get('http_kernel'),
      Request::create('/mcp', 'POST'),
      HttpKernelInterface::MAIN_REQUEST,
      $throwable,
    );
    $subscriber->onException($event);
    return $event;
  }

  /**
   * Builds a POST request to /mcp with a JSON-RPC payload.
   *
   * @param string $method
   *   JSON-RPC method name.
   * @param array<string, mixed> $params
   *   Method parameters.
   * @param string|null $sessionId
   *   Optional Mcp-Session-Id header value.
   */
  private function buildJsonRpcRequest(string $method, array $params = [], ?string $sessionId = NULL): Request {
    $server = ['CONTENT_TYPE' => 'application/json'];
    if ($sessionId !== NULL) {
      $server['HTTP_MCP_SESSION_ID'] = $sessionId;
    }
    return Request::create(
      '/mcp',
      'POST',
      [],
      [],
      [],
      $server,
      json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], JSON_THROW_ON_ERROR),
    );
  }

}
