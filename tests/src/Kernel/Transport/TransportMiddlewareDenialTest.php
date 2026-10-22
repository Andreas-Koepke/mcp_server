<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Transport;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\mcp_server\Transport\TransportMiddlewareCollector;
use Drupal\mcp_server_test\Middleware\StateArmedDenyingMiddleware;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-call authorization denials come from the transport middleware stack.
 *
 * A service tagged mcp_server.transport_middleware runs ahead of SDK dispatch
 * and can answer a tools/call with its own 401 or 403, which the controller
 * passes through untouched.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(McpServerController::class)]
#[CoversClass(TransportMiddlewareCollector::class)]
#[RunTestsInSeparateProcesses]
final class TransportMiddlewareDenialTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server', 'mcp_server_test'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server', 'mcp_server_test']);
    $this->setUpCurrentUser([], ['access mcp server']);
  }

  /**
   * The two denial shapes McpExceptionSubscriber uses for the route itself.
   *
   * @return array<string, array{int, int, string}>
   *   HTTP status, JSON-RPC error code and WWW-Authenticate challenge.
   */
  public static function denialProvider(): array {
    return [
      'missing credentials' => [401, -32001, 'Bearer realm="mcp_server"'],
      'insufficient scope' => [403, -32002, 'Bearer error="insufficient_scope"'],
    ];
  }

  /**
   * An armed middleware answers tools/call before the SDK sees the message.
   *
   * @dataProvider denialProvider
   */
  #[DataProvider('denialProvider')]
  public function testArmedMiddlewareDeniesToolCall(int $status, int $code, string $challenge): void {
    $session_id = $this->initialize();

    // Unarmed, the same stack serves the call.
    $served = $this->doRequest($this->buildJsonRpcRequest('tools/call', $this->echoParams(), $session_id, id: 7));
    $this->assertSame(Response::HTTP_OK, $served->getStatusCode(), (string) $served->getContent());
    $body = json_decode((string) $served->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayHasKey('result', $body);
    $this->assertStringContainsString('hello', json_encode($body['result'], JSON_THROW_ON_ERROR));

    $this->container->get('state')->set(StateArmedDenyingMiddleware::STATE_KEY, $status);
    $denied = $this->doRequest($this->buildJsonRpcRequest('tools/call', $this->echoParams(), $session_id, id: 42));

    $this->assertSame($status, $denied->getStatusCode(), (string) $denied->getContent());
    $this->assertSame($challenge, $denied->headers->get('WWW-Authenticate'));
    $this->assertStringStartsWith('application/json', (string) $denied->headers->get('Content-Type'));
    $body = json_decode((string) $denied->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame('2.0', $body['jsonrpc']);
    $this->assertSame($code, $body['error']['code']);
    $this->assertSame(42, $body['id']);

    // Other methods keep flowing to the SDK while the middleware is armed.
    // The middleware decoded this body to check the method, so this also
    // shows the SDK can still read it.
    $listed = $this->doRequest($this->buildJsonRpcRequest('tools/list', [], $session_id, id: 43));
    $this->assertSame(Response::HTTP_OK, $listed->getStatusCode(), (string) $listed->getContent());
    $body = json_decode((string) $listed->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayHasKey('tools', $body['result']);
  }

  /**
   * The denial precedes session resolution, so it needs no handshake.
   *
   * Without the middleware the SDK would answer this call with a 400 for the
   * missing Mcp-Session-Id.
   */
  public function testDenialNeedsNoSession(): void {
    $this->container->get('state')->set(StateArmedDenyingMiddleware::STATE_KEY, 401);

    $denied = $this->doRequest($this->buildJsonRpcRequest('tools/call', $this->echoParams()));

    $this->assertSame(Response::HTTP_UNAUTHORIZED, $denied->getStatusCode(), (string) $denied->getContent());
    $this->assertSame('Bearer realm="mcp_server"', $denied->headers->get('WWW-Authenticate'));
  }

  /**
   * Opens a session and returns its id.
   */
  private function initialize(): string {
    $initialized = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'middleware-denial', 'version' => '1.0'],
    ]));
    $this->assertSame(Response::HTTP_OK, $initialized->getStatusCode(), (string) $initialized->getContent());
    $session_id = $initialized->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);
    return $session_id;
  }

  /**
   * Parameters for a tools/call of the test_echo fixture.
   *
   * @return array<string, mixed>
   *   The tools/call params.
   */
  private function echoParams(): array {
    return ['name' => 'test_echo', 'arguments' => ['message' => 'hello']];
  }

}
