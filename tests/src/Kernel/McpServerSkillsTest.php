<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use GuzzleHttp\Psr7\ServerRequest;
use Mcp\Server;
use Mcp\Server\Transport\StreamableHttpTransport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Uid\Uuid;

/**
 * Tests enabled-module directory registration through the SDK Skills API.
 *
 * The registered-directory test requires the proposed php-sdk#372 API.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerSkillsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['mcp_server']);
  }

  /**
   * Enabled modules contribute conventional directories without registration.
   */
  public function testModuleDirectories(): void {
    $baseline = $this->exchange([['resources/list', []]]);
    $baseline_resources = array_column($baseline[1]['resources'], 'uri');
    $this->enableModules(['mcp_server_skills_test', 'mcp_server_skills_other_test']);
    $uri = 'skill://draft-page/SKILL.md';
    $result = $this->exchange([
      ['skills/list', []],
      ['skills/get', ['uri' => $uri]],
      ['resources/read', ['uri' => 'skill://draft-page/references/check.txt']],
    ]);
    $this->assertArrayHasKey('io.modelcontextprotocol/skills', $result[0]['capabilities']['extensions']);
    $uris = array_column($result[1]['skills'], 'uri');
    $this->assertContains($uri, $uris);
    $this->assertContains('skill://review-page/SKILL.md', $uris);
    $this->assertSame($uri, $result[2]['skill']['uri']);
    $this->assertCount(2, $result[2]['skill']['resources']);
    $this->assertSame("Verify that the page remains unpublished.\n", $result[3]['contents'][0]['text']);

    // Fresh server builds must retain the module's registrations.
    $this->assertEqualsCanonicalizing($uris, array_column($this->exchange([['skills/list', []]])[1]['skills'], 'uri'));
    $this->disableModules(['mcp_server_skills_test']);
    $remaining = array_column($this->exchange([['skills/list', []]])[1]['skills'], 'uri');
    $this->assertNotContains($uri, $remaining);
    $this->assertContains('skill://review-page/SKILL.md', $remaining);
    $this->disableModules(['mcp_server_skills_other_test']);
    $result = $this->exchange([['resources/list', []]]);
    $this->assertSame($baseline[0]['capabilities']['extensions'] ?? [], $result[0]['capabilities']['extensions'] ?? []);
    $this->assertEqualsCanonicalizing($baseline_resources, array_column($result[1]['resources'], 'uri'));
    $this->assertNotContains($uri, array_column($result[1]['resources'], 'uri'));
  }

  /**
   * Conflicting modules must never silently replace another module's content.
   */
  public function testModuleCollision(): void {
    $this->enableModules(['mcp_server_skills_test', 'mcp_server_skills_collision_test']);
    try {
      $this->container->get('mcp_server.server.factory')->create();
    }
    catch (\LogicException $exception) {
      $this->assertStringContainsString('Skill resource "skill://draft-page/SKILL.md"', $exception->getMessage());
      $this->assertStringContainsString('"mcp_server_skills_test"', $exception->getMessage());
      $this->assertStringContainsString('"mcp_server_skills_collision_test"', $exception->getMessage());
      return;
    }
    $this->fail('Conflicting module resources must prevent server creation.');
  }

  /**
   * Exercises the factory's SDK wiring without endpoint authentication setup.
   */
  private function exchange(array $calls): array {
    $server = $this->container->get('mcp_server.server.factory')->create();
    $session = NULL;
    $initialize = [
      'initialize',
      [
        'protocolVersion' => '2025-11-25',
        'capabilities' => ['extensions' => ['io.modelcontextprotocol/skills' => new \stdClass()]],
        'clientInfo' => ['name' => 'skills-test', 'version' => '1'],
      ],
    ];
    $calls = array_merge([$initialize], $calls);
    try {
      return array_map(function (array $call) use ($server, &$session): array {
        return $this->request($server, $call[0], $call[1], $session);
      }, $calls);
    }
    finally {
      if ($session !== NULL) {
        $this->container->get('mcp_server.shared_tempstore_session_store')->destroy(Uuid::fromString($session));
      }
    }
  }

  /**
   * Sends one JSON-RPC request over the SDK transport.
   */
  private function request(Server $server, string $method, array $params, ?string &$session): array {
    $headers = [
      'Content-Type' => 'application/json',
      'Accept' => 'application/json, text/event-stream',
      'MCP-Protocol-Version' => '2025-11-25',
    ];
    if ($session !== NULL) {
      $headers['Mcp-Session-Id'] = $session;
    }
    $body = json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params], JSON_THROW_ON_ERROR);
    $request = new ServerRequest('POST', 'http://localhost/mcp', $headers, $body);
    $response = $server->run(new StreamableHttpTransport($request, middleware: []));
    $session = $response->getHeaderLine('Mcp-Session-Id') ?: $session;
    $body = (string) $response->getBody();
    if (str_contains($response->getHeaderLine('Content-Type'), 'text/event-stream')) {
      preg_match('/^data: ([^\r\n]+)/m', $body, $matches);
      $this->assertArrayHasKey(1, $matches);
      $body = $matches[1];
    }
    $decoded = json_decode($body, TRUE, flags: JSON_THROW_ON_ERROR);
    $this->assertArrayHasKey('result', $decoded, $body);
    return $decoded['result'];
  }

}
