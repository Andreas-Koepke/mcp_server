<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Transport;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\McpServerServiceProvider;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Transport\StreamableHttpTransport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kernel tests for the MCP-Protocol-Version check on the HTTP endpoint.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(McpServerServiceProvider::class)]
#[RunTestsInSeparateProcesses]
final class ProtocolVersionTest extends KernelTestBase {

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
    $this->setUpCurrentUser([], ['access mcp server']);
  }

  /**
   * A 2026-07-28 request reaches the SDK instead of a 400 at the edge.
   */
  public function testModernEraRequestIsServed(): void {
    // @phpstan-ignore function.alreadyNarrowedType (false on mcp/sdk 0.7)
    if (!method_exists(StreamableHttpTransport::class, 'handshakeMiddleware')) {
      $this->markTestSkipped('mcp/sdk 0.7 does not serve the 2026-07-28 era.');
    }

    $request = $this->buildJsonRpcRequest('server/discover', [
      '_meta' => [
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => new \stdClass(),
      ],
    ], '2026-07-28');
    $request->headers->set('Mcp-Method', 'server/discover');
    $response = $this->doRequest($request);

    $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayNotHasKey('error', $body);
    $this->assertArrayHasKey('result', $body);
  }

  /**
   * A handshake-era request with an unknown version header is still refused.
   */
  public function testUnsupportedVersionHeaderIsRejected(): void {
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list', [], '2099-01-01'));

    $this->assertSame(400, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    // mcp/sdk 0.7 answers with Invalid params; 0.8 added a dedicated code.
    // @phpstan-ignore function.alreadyNarrowedType (false on mcp/sdk 0.7)
    $expected_code = method_exists(StreamableHttpTransport::class, 'handshakeMiddleware') ? -32022 : -32602;
    $this->assertSame($expected_code, $body['error']['code']);
  }

  /**
   * Builds a POST request to /mcp with a JSON-RPC payload.
   *
   * @param string $method
   *   JSON-RPC method name.
   * @param array<string, mixed> $params
   *   Method parameters.
   * @param string $protocolVersion
   *   The MCP-Protocol-Version header value.
   */
  private function buildJsonRpcRequest(string $method, array $params, string $protocolVersion): Request {
    return Request::create(
      '/mcp',
      'POST',
      [],
      [],
      [],
      [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_MCP_PROTOCOL_VERSION' => $protocolVersion,
      ],
      json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], JSON_THROW_ON_ERROR),
    );
  }

}
