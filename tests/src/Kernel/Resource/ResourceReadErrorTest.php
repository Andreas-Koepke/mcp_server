<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Resource;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the JSON-RPC errors a resources/read answers over the /mcp endpoint.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ResourceReadErrorTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  private const RESOURCE_NOT_FOUND = -32002;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'tool',
    'mcp_server',
    'mcp_server_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
    $this->setCurrentUser($this->createUser(['access mcp server']));
  }

  /**
   * A denied read answers exactly like a read of a resource that is missing.
   */
  public function testDeniedAndMissingReadsAnswerResourceNotFound(): void {
    $this->setProviderConfiguration(['forbid' => TRUE, 'missing' => FALSE]);
    $denied = $this->readResource('test://hello');

    $this->container->get('cache.default')->deleteAll();
    $this->setProviderConfiguration(['forbid' => FALSE, 'missing' => TRUE]);
    $missing = $this->readResource('test://hello');

    $this->assertSame(self::RESOURCE_NOT_FOUND, $denied['error']['code']);
    $this->assertSame($missing['error'], $denied['error']);
  }

  /**
   * Opens a session and reads one resource, returning the decoded reply.
   *
   * @return array<string, mixed>
   *   The decoded JSON-RPC response to resources/read.
   */
  private function readResource(string $uri): array {
    $initialized = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'resource-read-error', 'version' => '1.0'],
    ]));
    $session_id = $initialized->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);

    $response = $this->doRequest($this->buildJsonRpcRequest(
      'resources/read',
      ['uri' => $uri],
      $session_id,
    ));
    $this->assertSame(200, $response->getStatusCode());
    return json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
  }

  /**
   * Writes the test_resource configuration.
   *
   * @param array<string, bool> $configuration
   *   The test_resource plugin configuration.
   */
  private function setProviderConfiguration(array $configuration): void {
    $this->container->get('config.factory')
      ->getEditable('mcp_server.resource_providers')
      ->set('plugins', [
        [
          'id' => 'test_resource',
          'enabled' => TRUE,
          'configuration' => ['enabled' => TRUE] + $configuration,
        ],
      ])
      ->save();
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
    $server = [
      'CONTENT_TYPE' => 'application/json',
      'HTTP_ACCEPT' => 'application/json, text/event-stream',
    ];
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
