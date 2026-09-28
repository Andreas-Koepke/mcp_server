<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Controller;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Controller\McpServerController;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests addressing a server by machine name under the base path.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(McpServerController::class)]
#[RunTestsInSeparateProcesses]
final class McpServerEndpointTest extends KernelTestBase {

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
   * Each enabled server answers at its own path; anything else is a 404.
   */
  public function testServerPath(): void {
    McpServer::create(['id' => 'echo_only', 'label' => 'Echo', 'tools' => ['test_echo']])->save();
    $this->assertSame(['test_echo'], $this->listToolNames('/mcp/echo_only'));
    $this->assertContains('test_no_input', $this->listToolNames('/mcp/default'));

    // A session opened on one server does not resume on another.
    $init = $this->postJsonRpc('/mcp/echo_only', 'initialize', [
      'protocolVersion' => '2024-11-05',
      'capabilities' => [],
      'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ]);
    $session_id = $init->headers->get('Mcp-Session-Id');
    $this->assertSame(200, $this->postJsonRpc('/mcp/echo_only', 'tools/list', [], $session_id)->getStatusCode());
    $this->assertSame(404, $this->postJsonRpc('/mcp/default', 'tools/list', [], $session_id)->getStatusCode());

    McpServer::create(['id' => 'off', 'label' => 'Off', 'status' => FALSE])->save();
    $this->assertSame(404, $this->postJsonRpc('/mcp/off', 'tools/list')->getStatusCode());
    $this->assertSame(404, $this->postJsonRpc('/mcp/missing', 'tools/list')->getStatusCode());
  }

}
