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
use Symfony\Component\Uid\Uuid;

/**
 * Tests which tools a server entity exposes and how it tracks dependencies.
 *
 * @group mcp_server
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
   * A tool that fails its enabled check does not block other tools.
   */
  public function testMisconfiguredToolDoesNotBlockOtherTools(): void {
    $factory = $this->container->get('mcp_server.server.factory');
    $exposed = $factory->exposedTools(McpServer::load('default'));

    $this->assertArrayHasKey('test_echo', $exposed);
    $this->assertArrayNotHasKey('test_throwing_enabled', $exposed);
  }

  /**
   * An inaccessible duplicate does not hide an accessible tool with that name.
   */
  public function testAccessIsCheckedBeforeDuplicateNamesAreDiscarded(): void {
    $state = $this->container->get('state');
    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $state->set('mcp_server_test.duplicate_tool_names', TRUE);
    $manager->clearCachedDefinitions();

    try {
      $definitions = $manager->getDefinitions();
      $this->assertSame('test_duplicate_name', $definitions['test_echo']->id());
      $this->assertSame('test_duplicate_name', $definitions['test_permission_gated']->id());
      $account = $this->container->get('current_user');
      $this->assertFalse($manager->createInstance('test_echo')->checkAccess($account)->isAllowed());
      $this->assertTrue($manager->createInstance('test_permission_gated')->checkAccess($account)->isAllowed());
      $names = $this->listToolNames('/mcp/default');
    }
    finally {
      $state->delete('mcp_server_test.duplicate_tool_names');
      $manager->clearCachedDefinitions();
    }

    $this->assertContains('test_duplicate_name', $names);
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
   * A listed tool's declared module dependencies are recorded and honored.
   */
  public function testToolModuleDependencies(): void {
    $server = McpServer::create(['id' => 'declared', 'label' => 'Declared', 'tools' => ['test_dependent']]);
    $server->save();
    $modules = $server->getDependencies()['module'];
    $this->assertContains('mcp_server_test', $modules);
    $this->assertContains('user', $modules);

    $this->assertTrue($server->onDependencyRemoval(['module' => ['user']]));
    $this->assertSame([], $server->getTools());
  }

  /**
   * Listed tools whose definitions are already gone are pruned, not fatal.
   *
   * Mid-uninstall the removed module's definitions may no longer be
   * discoverable; keeping an unresolvable entry would make ConfigManager
   * delete the whole server instead of pruning the tool. This deliberately
   * pins the broad fail-safe: ANY dependency removal prunes EVERY
   * unresolvable entry (with a warning logged), even entries unrelated to
   * what is being removed.
   */
  public function testDependencyRemovalPrunesUndiscoverableTools(): void {
    $server = McpServer::create(['id' => 'stale_prune', 'label' => 'Stale', 'tools' => ['ghost', 'test_echo']]);
    $server->save();
    $this->assertTrue($server->onDependencyRemoval(['module' => ['some_module']]));
    $this->assertSame(['test_echo'], $server->getTools());
  }

  /**
   * The tools allowlist is normalized on save.
   */
  public function testToolsNormalizedOnSave(): void {
    $server = McpServer::create([
      'id' => 'normalized',
      'label' => 'Normalized',
      'tools' => ['test_no_input', 'test_echo', 'test_no_input'],
    ]);
    $server->save();
    $this->assertSame(['test_echo', 'test_no_input'], $server->getTools());
  }

  /**
   * Deleting a server removes its sessions and clears the default pointer.
   */
  public function testDeleteCleansSessionsAndDefaultPointer(): void {
    $server = McpServer::create(['id' => 'doomed', 'label' => 'Doomed']);
    $server->save();
    $store = $this->container->get('mcp_server.session_store.factory')->get($server);
    $session_id = Uuid::v4();
    $this->assertTrue($store->write($session_id, 'data'));
    $collection = $this->container->get('keyvalue.expirable')->get('tempstore.shared.mcp_sessions.doomed');
    $this->assertNotNull($collection->get($session_id->toRfc4122()));

    $this->config('mcp_server.settings')->set('default_server', 'doomed')->save();
    $server->delete();

    $this->assertNull($collection->get($session_id->toRfc4122()));
    $this->assertNull($this->config('mcp_server.settings')->get('default_server'));

    // During a config import the sync directory owns mcp_server.settings, so
    // only the sessions go; the pointer is left for the importer to write.
    $synced = McpServer::create(['id' => 'synced', 'label' => 'Synced']);
    $synced->save();
    $this->assertTrue($this->container->get('mcp_server.session_store.factory')->get($synced)->write($session_id, 'data'));
    $synced_collection = $this->container->get('keyvalue.expirable')->get('tempstore.shared.mcp_sessions.synced');
    $this->config('mcp_server.settings')->set('default_server', 'synced')->save();
    $synced->setSyncing(TRUE);
    $synced->delete();

    $this->assertNull($synced_collection->get($session_id->toRfc4122()));
    $this->assertSame('synced', $this->config('mcp_server.settings')->get('default_server'));
  }

  /**
   * Renaming a server cleans the old sessions and follows the pointer.
   */
  public function testRenameCleansOldSessionCollection(): void {
    $server = McpServer::create(['id' => 'before', 'label' => 'Before']);
    $server->save();
    $this->config('mcp_server.settings')->set('default_server', 'before')->save();
    $store = $this->container->get('mcp_server.session_store.factory')->get($server);
    $session_id = Uuid::v4();
    $this->assertTrue($store->write($session_id, 'data'));
    $collection = $this->container->get('keyvalue.expirable')->get('tempstore.shared.mcp_sessions.before');
    $this->assertNotNull($collection->get($session_id->toRfc4122()));

    $server->set('id', 'after');
    $server->save();

    $this->assertNull($collection->get($session_id->toRfc4122()));
    $this->assertSame('after', $this->config('mcp_server.settings')->get('default_server'));

    // A rename during config import still drops the old sessions but leaves
    // the pointer to the importer.
    $this->assertTrue($this->container->get('mcp_server.session_store.factory')->get($server)->write($session_id, 'data'));
    $after_collection = $this->container->get('keyvalue.expirable')->get('tempstore.shared.mcp_sessions.after');
    $server->setSyncing(TRUE);
    $server->set('id', 'synced');
    $server->save();

    $this->assertNull($after_collection->get($session_id->toRfc4122()));
    $this->assertSame('after', $this->config('mcp_server.settings')->get('default_server'));
  }

}
