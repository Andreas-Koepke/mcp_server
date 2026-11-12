<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\mcp_server\Principal\PrincipalRequestStateBinder;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests that sessions and request states serve only the account they began.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(McpServerController::class)]
#[CoversClass(PrincipalRequestStateBinder::class)]
#[RunTestsInSeparateProcesses]
final class PrincipalBindingTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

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
    $this->installConfig(['mcp_server']);
  }

  /**
   * Another account gets 404 on a session it did not open, and can't end it.
   */
  public function testSessionServesOnlyTheAccountThatOpenedIt(): void {
    $editor = $this->createUser(['access mcp server']);
    $reviewer = $this->createUser(['access mcp server']);

    $this->setCurrentUser($editor);
    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]));
    $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $session_id = $response->headers->get('Mcp-Session-Id');
    $this->assertIsString($session_id);

    $this->assertSame(200, $this->doRequest($this->buildJsonRpcRequest('ping', [], $session_id, '2025-06-18', 2))->getStatusCode());

    $this->setCurrentUser($reviewer);
    $this->assertSame(404, $this->doRequest($this->buildJsonRpcRequest('ping', [], $session_id, '2025-06-18', 3))->getStatusCode());
    $this->assertSame(404, $this->doRequest($this->buildDeleteRequest($session_id))->getStatusCode());

    $this->setCurrentUser($editor);
    $this->assertSame(200, $this->doRequest($this->buildJsonRpcRequest('ping', [], $session_id, '2025-06-18', 4))->getStatusCode());
  }

  /**
   * Another account can't continue a multi round-trip call with its state.
   */
  public function testRequestStateVerifiesOnlyForTheAccountThatGotIt(): void {
    $editor = $this->createUser(['access mcp server']);
    $reviewer = $this->createUser(['access mcp server']);

    $this->setCurrentUser($editor);
    $second_round = $this->callModernTool([
      'inputResponses' => [
        'color' => ['action' => 'accept', 'content' => ['color' => 'teal']],
      ],
    ]);
    $this->assertSame(200, $second_round->getStatusCode(), (string) $second_round->getContent());
    $request_state = json_decode((string) $second_round->getContent(), TRUE, 512, JSON_THROW_ON_ERROR)['result']['requestState'] ?? NULL;
    $this->assertIsString($request_state);
    $last_round = [
      'inputResponses' => [
        'size' => ['action' => 'accept', 'content' => ['size' => 'large']],
      ],
      'requestState' => $request_state,
    ];

    $this->setCurrentUser($reviewer);
    $this->assertSame(Response::HTTP_BAD_REQUEST, $this->callModernTool($last_round)->getStatusCode());

    $this->setCurrentUser($editor);
    $this->assertSame(200, $this->callModernTool($last_round)->getStatusCode());
  }

  /**
   * Builds a DELETE request that ends the session.
   */
  private function buildDeleteRequest(string $session_id): Request {
    return Request::create('/mcp', 'DELETE', server: [
      'HTTP_ACCEPT' => 'application/json, text/event-stream',
      'HTTP_MCP_SESSION_ID' => $session_id,
      'HTTP_MCP_PROTOCOL_VERSION' => '2025-06-18',
    ]);
  }

  /**
   * Sends a protocol 2026-07-28 tools/call of the tool that elicits twice.
   *
   * @param array<string, mixed> $round
   *   The multi round-trip params: inputResponses and requestState.
   */
  private function callModernTool(array $round): Response {
    $request = $this->buildJsonRpcRequest('tools/call', [
      'name' => 'test_eliciting_twice',
      'arguments' => new \stdClass(),
      '_meta' => [
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => [
          'elicitation' => new \stdClass(),
        ],
      ],
    ] + $round, protocol_version: '2026-07-28');
    $request->headers->set('Mcp-Method', 'tools/call');
    $request->headers->set('Mcp-Name', 'test_eliciting_twice');
    return $this->doRequest($request);
  }

}
