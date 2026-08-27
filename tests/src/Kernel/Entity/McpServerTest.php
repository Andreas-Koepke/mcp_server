<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Entity;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests which tools a server entity exposes and how it tracks dependencies.
 */
#[Group('mcp_server')]
#[CoversClass(McpServer::class)]
#[RunTestsInSeparateProcesses]
final class McpServerTest extends KernelTestBase {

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
   * The default server exposes every tool; an allowlist narrows it.
   */
  public function testToolSelection(): void {
    $all = $this->listToolNames('default');
    $this->assertContains('test_echo', $all);
    $this->assertContains('test_no_input', $all);

    McpServer::create(['id' => 'echo_only', 'label' => 'Echo', 'tools' => ['test_echo']])->save();
    $this->assertSame(['test_echo'], $this->listToolNames('echo_only'));

    McpServer::create(['id' => 'empty', 'label' => 'Empty', 'tools' => []])->save();
    $this->assertSame([], $this->listToolNames('empty'));

    McpServer::create(['id' => 'stale', 'label' => 'Stale', 'tools' => ['test_echo', 'ghost']])->save();
    $this->assertSame(['test_echo'], $this->listToolNames('stale'));

    McpServer::create(['id' => 'off', 'label' => 'Off', 'status' => FALSE])->save();
    $this->setDefaultServer('off');
    $this->expectException(\RuntimeException::class);
    $this->container->get('mcp_server.server.factory')->create();
  }

  /**
   * Listed tools pull in their providing module as a dependency.
   */
  public function testToolDependencies(): void {
    $server = McpServer::create(['id' => 'deps', 'label' => 'Deps', 'tools' => ['test_echo']]);
    $server->save();
    $this->assertSame(['mcp_server_test'], $server->getDependencies()['module']);

    $this->assertTrue($server->onDependencyRemoval(['module' => ['mcp_server_test']]));
    $this->assertSame([], $server->getTools());

    $all = McpServer::create(['id' => 'all', 'label' => 'All']);
    $all->save();
    $this->assertArrayNotHasKey('module', $all->getDependencies());
    $this->assertFalse($all->onDependencyRemoval(['module' => ['mcp_server_test']]));
    $this->assertTrue($all->exposesAllTools());
  }

  /**
   * Lists the tool names the given server answers with at the base path.
   *
   * @return list<string>
   *   Sorted tool names from tools/list.
   */
  private function listToolNames(string $server_id): array {
    $this->setDefaultServer($server_id);

    $init = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2024-11-05',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]));
    $this->assertSame(200, $init->getStatusCode(), (string) $init->getContent());
    $session_id = $init->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);

    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list', [], $session_id));
    $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $names = array_column($body['result']['tools'] ?? [], 'name');
    sort($names);
    return $names;
  }

  /**
   * Points the base path at the given server.
   */
  private function setDefaultServer(string $server_id): void {
    $this->config('mcp_server.settings')->set('default_server', $server_id)->save();
  }

  /**
   * Builds a JSON-RPC POST to the base path.
   */
  private function buildJsonRpcRequest(string $method, array $params = [], ?string $session_id = NULL): Request {
    $server = ['CONTENT_TYPE' => 'application/json'];
    if ($session_id !== NULL) {
      $server['HTTP_MCP_SESSION_ID'] = $session_id;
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
