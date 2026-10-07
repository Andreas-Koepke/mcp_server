<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Controller;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Lock\DatabaseLockBackend;
use Drupal\Core\Routing\RouteMatch;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\mcp_server\EventSubscriber\McpExceptionSubscriber;
use Drupal\mcp_server\Exception\McpAuthorizationDeniedException;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server;
use Mcp\Server\Session\InMemorySessionStore;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;

/**
 * Kernel tests for McpServerController access control and session locking.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Controller\McpServerController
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
    $this->setUpCurrentUser([], ['access mcp server']);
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
   * The default transport middleware list does not log the SDK's warning.
   *
   * Core tags none of the SDK's edge middleware, and mcp/sdk 0.8 warns on
   * every request when the transport gets an empty middleware list.
   */
  public function testDefaultMiddlewareListDoesNotLogEmptyListWarning(): void {
    $this->setUpCurrentUser([], ['access mcp server']);
    $log = new TestLogger();
    $this->container->set('logger.channel.mcp_server', $log);

    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]));

    $this->assertSame(200, $response->getStatusCode());
    $this->assertFalse($log->hasRecordThatContains('empty middleware list'));
  }

  /**
   * The session lock is held until a streamed response finishes.
   *
   * The tool rolls back a transaction it opened before suspending. Releasing
   * the lock while that transaction is open would let the rollback restore
   * the deleted semaphore row.
   */
  public function testStreamedResponseHoldsSessionLockUntilSent(): void {
    /** @var \ArrayObject<string, bool> $state */
    $state = new \ArrayObject();
    [$response, $lock_name] = $this->callSuspendingTool($state, TRUE);
    $lock = $this->container->get('lock');
    $this->assertFalse($state['completed']);
    $this->assertFalse($lock->lockMayBeAvailable($lock_name));

    $wire = '';
    ob_start(static function (string $chunk) use (&$wire): string {
      $wire .= $chunk;
      return '';
    });
    try {
      $response->sendContent();
    }
    finally {
      ob_end_clean();
    }

    $this->assertStringContainsString('Suspending tool finished', $wire);
    $this->assertTrue($state['completed']);
    $this->assertFalse($this->container->get('database')->inTransaction());
    $this->assertTrue($lock->lockMayBeAvailable($lock_name));
  }

  /**
   * A streamed response that is never sent is freed by releaseAll().
   *
   * The stream callback never runs in this case, so the lock depends on the
   * shutdown function that DatabaseLockBackend registers.
   */
  public function testUnsentStreamedResponseLockIsFreedByReleaseAll(): void {
    /** @var \ArrayObject<string, bool> $state */
    $state = new \ArrayObject();
    [$response, $lock_name] = $this->callSuspendingTool($state, FALSE);
    $lock = $this->container->get('lock');
    $this->assertInstanceOf(StreamedResponse::class, $response);
    $this->assertFalse($lock->lockMayBeAvailable($lock_name));

    $lock->releaseAll();

    $this->assertFalse($state['completed']);
    $this->assertTrue($lock->lockMayBeAvailable($lock_name));
  }

  /**
   * Calls a tool that suspends its Fiber, through the real SDK transport.
   *
   * @param \ArrayObject<string, bool> $state
   *   Receives a 'completed' key, TRUE once the tool resumes and returns.
   * @param bool $in_transaction
   *   Whether the tool suspends inside a transaction that it then rolls back.
   *
   * @return array{\Symfony\Component\HttpFoundation\StreamedResponse, string}
   *   The unsent streamed response and the session lock name.
   */
  private function callSuspendingTool(\ArrayObject $state, bool $in_transaction): array {
    $state['completed'] = FALSE;
    $database = $this->container->get('database');
    $this->container->set('lock', new DatabaseLockBackend($database));
    $server = Server::builder()
      ->setServerInfo('lock-regression', '1.0.0')
      ->setSession(new InMemorySessionStore())
      ->addTool(static function () use ($database, $in_transaction, $state): string {
        $transaction = $in_transaction ? $database->startTransaction() : NULL;
        \Fiber::suspend();
        $transaction?->rollBack();
        $state['completed'] = TRUE;
        return 'Suspending tool finished';
      }, name: 'suspending_fixture')
      ->build();
    $this->container->set('mcp_server.server', $server);
    $controller = McpServerController::create($this->container);
    $factory = $this->container->get('psr7.http_message_factory');

    $request = $this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'lock-regression', 'version' => '1.0'],
    ]);
    $initialized = $controller->handle($request, $factory->createRequest($request));
    $session_id = $initialized->getHeaderLine('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);

    $request = $this->buildJsonRpcRequest('tools/call', [
      'name' => 'suspending_fixture',
      'arguments' => new \stdClass(),
    ], $session_id);
    $response = $controller->handle($request, $factory->createRequest($request));
    $this->assertInstanceOf(StreamedResponse::class, $response);

    return [$response, 'mcp_session:' . hash('sha256', $session_id)];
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
