<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Capability\FiberShield;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A handler that suspends the fiber for Drupal still answers as JSON.
 *
 * EntityStorageBase::loadMultiple() suspends the running fiber with
 * FiberResumeType::Immediate. Unshielded, the SDK reads that as a payload for
 * the client and answers the POST as text/event-stream. Both dispatch paths
 * are covered: tools/call and resources/read through the reference handler,
 * and completion/complete, which the SDK dispatches to providers directly.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(FiberShield::class)]
#[RunTestsInSeparateProcesses]
final class FiberShieldTest extends KernelTestBase {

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
   * The IDs of every user account, as strings in ascending order.
   *
   * @var list<string>
   */
  private array $userIds;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server', 'mcp_server_test']);
    $this->setUpCurrentUser([], ['access mcp server']);
    // A second account so the fixtures load more than the acting user. The
    // IDs are read back rather than assumed: the trait may seed extra
    // accounts, and MySQL and SQLite hand out different IDs.
    $this->createUser();
    $ids = $this->container->get('entity_type.manager')->getStorage('user')
      ->getQuery()->accessCheck(FALSE)->sort('uid')->execute();
    $this->userIds = array_map(strval(...), array_values($ids));
    $this->assertGreaterThanOrEqual(2, count($this->userIds));
  }

  /**
   * Every dispatch path answers a JSON-only client with application/json.
   */
  public function testSuspendingHandlersAnswerAsJson(): void {
    $body = $this->assertJsonResult('tools/call', [
      'name' => 'test_entity_loading',
      'arguments' => new \stdClass(),
    ]);
    $this->assertSame(count($this->userIds), $body['result']['structuredContent']['loaded']);

    $body = $this->assertJsonResult('completion/complete', [
      'ref' => ['type' => 'ref/resource', 'uri' => 'test://entity/{id}'],
      'argument' => ['name' => 'id', 'value' => ''],
    ]);
    $this->assertSame($this->userIds, $body['result']['completion']['values']);

    $uri = 'test://entity/' . end($this->userIds);
    $body = $this->assertJsonResult('resources/read', ['uri' => $uri]);
    $this->assertSame($uri, $body['result']['contents'][0]['uri']);
  }

  /**
   * Sends a request in a fresh session and asserts a JSON result came back.
   *
   * @return array<string, mixed>
   *   The decoded JSON-RPC response.
   */
  private function assertJsonResult(string $method, array $params): array {
    $initialized = $this->doRequest($this->buildRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'fiber-shield', 'version' => '1.0'],
    ]));
    $session_id = $initialized->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);

    $response = $this->doRequest($this->buildRequest($method, $params, $session_id));

    $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), $method);
    $this->assertStringStartsWith('application/json', (string) $response->headers->get('Content-Type'), $method);
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayHasKey('result', $body, $method);
    return $body;
  }

  /**
   * Builds a POST to /mcp that accepts both JSON and an event stream.
   */
  private function buildRequest(string $method, array $params, ?string $session_id = NULL): Request {
    $server = [
      'CONTENT_TYPE' => 'application/json',
      'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
    if ($session_id !== NULL) {
      $server['HTTP_MCP_SESSION_ID'] = $session_id;
    }
    return Request::create('/mcp', 'POST', [], [], [], $server, json_encode([
      'jsonrpc' => '2.0',
      'id' => 1,
      'method' => $method,
      'params' => $params,
    ], JSON_THROW_ON_ERROR));
  }

}
