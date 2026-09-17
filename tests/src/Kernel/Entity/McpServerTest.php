<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Entity;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\McpServerFactory;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests which tools a server entity exposes and how it tracks dependencies.
 */
#[Group('mcp_server')]
#[CoversClass(McpServer::class)]
#[CoversClass(McpServerFactory::class)]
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
    $all = $this->listToolNames('/mcp/default');
    $this->assertContains('test_echo', $all);
    $this->assertContains('test_no_input', $all);

    McpServer::create(['id' => 'echo_only', 'label' => 'Echo', 'tools' => ['test_echo']])->save();
    $this->assertSame(['test_echo'], $this->listToolNames('/mcp/echo_only'));

    McpServer::create(['id' => 'empty', 'label' => 'Empty', 'tools' => []])->save();
    $this->assertSame([], $this->listToolNames('/mcp/empty'));

    McpServer::create(['id' => 'stale', 'label' => 'Stale', 'tools' => ['test_echo', 'ghost']])->save();
    $this->assertSame(['test_echo'], $this->listToolNames('/mcp/stale'));

    // The listing drush mcp:tools prints is the configured inventory; the
    // wire additionally applies checkAccess() for the acting account, so
    // tools/list must equal the inventory filtered by access.
    $factory = $this->container->get('mcp_server.server.factory');
    $account = $this->container->get('current_user');
    foreach (['default', 'echo_only', 'empty', 'stale'] as $id) {
      $names = array_keys(array_filter(
        $factory->exposedTools(McpServer::load($id)),
        fn ($plugin) => $plugin->checkAccess($account)->isAllowed(),
      ));
      sort($names);
      $this->assertSame($this->listToolNames('/mcp/' . $id), $names, $id);
    }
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

}
