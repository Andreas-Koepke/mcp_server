<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Pins that addDiscovery() tools bypass the server gates.
 *
 * Discovery-registered tools are module-level extensions loaded on every
 * server: the tools allowlist, isEnabled(), checkAccess() and the
 * exposedTools() inventory do not apply to them. If that extension point
 * is ever gated per server, this test and the addDiscovery() docblock
 * change together.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class DiscoveredToolsBypassGatesTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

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
    'mcp_server',
    'mcp_server_test',
    'mcp_server_discovery_test',
  ];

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
   * An empty allowlist still serves discovery-registered tools.
   */
  public function testDiscoveredToolBypassesAllowlistAndInventory(): void {
    McpServer::create(['id' => 'locked', 'label' => 'Locked', 'tools' => []])->save();

    $names = $this->listToolNames('/mcp/locked');
    $this->assertContains('discovery_bypass_tool', $names);
    $this->assertNotContains('test_echo', $names);

    $factory = $this->container->get('mcp_server.server.factory');
    $this->assertSame([], $factory->exposedTools(McpServer::load('locked')));

    // The tool is also callable by a minimally-privileged account, pinning
    // that the checkAccess() gate does not apply to discovery tools.
    $init = $this->postJsonRpc('/mcp/locked', 'initialize', [
      'protocolVersion' => '2024-11-05',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]);
    $session_id = $init->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);
    $response = $this->postJsonRpc('/mcp/locked', 'tools/call', [
      'name' => 'discovery_bypass_tool',
      'arguments' => ['text' => 'pass-through'],
    ], $session_id);
    $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayNotHasKey('error', $body);
    $this->assertSame('pass-through', $body['result']['content'][0]['text']);
  }

}
