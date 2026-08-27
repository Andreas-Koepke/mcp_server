<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\Core\Session\AccountSwitcherInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Session\SessionStoreFactory;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Uid\Uuid;

/**
 * Tests that session entries are owned by the user the server is built for.
 *
 * The session store factory is a shared service constructed before any
 * request or Drush command runs. Entry points that switch accounts afterwards,
 * such as the STDIO command running as a selected user, must see their
 * account as the owner rather than whoever was current when the container was
 * built.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class SharedTempStoreSessionStoreTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * The server whose sessions are written.
   */
  private McpServer $server;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->server = McpServer::create(['id' => 'first', 'label' => 'First']);
    $this->server->save();
  }

  /**
   * A store built after an account switch records the switched account.
   */
  public function testOwnerFollowsAccountSwitches(): void {
    $switcher = $this->container->get('account_switcher');
    $this->assertInstanceOf(AccountSwitcherInterface::class, $switcher);

    $anonymous_session = Uuid::v4();
    $this->assertTrue($this->sessionStoreFactory()->get($this->server)->write($anonymous_session, 'anonymous'));
    $this->assertSame(0, $this->ownerOf('first', $anonymous_session));

    $account = $this->createUser();
    $switcher->switchTo($account);
    try {
      $store = $this->sessionStoreFactory()->get($this->server);
      $switched_session = Uuid::v4();
      $this->assertTrue($store->write($switched_session, 'switched'));
      $this->assertSame((int) $account->id(), $this->ownerOf('first', $switched_session));
      $this->assertSame('anonymous', $store->read($anonymous_session));
    }
    finally {
      $switcher->switchBack();
    }

    $restored_session = Uuid::v4();
    $this->assertTrue($this->sessionStoreFactory()->get($this->server)->write($restored_session, 'restored'));
    $this->assertSame(0, $this->ownerOf('first', $restored_session));
  }

  /**
   * A session written for one server does not exist for another.
   */
  public function testServersHaveSeparateCollections(): void {
    $other_server = McpServer::create(['id' => 'second', 'label' => 'Second']);
    $other_server->save();

    $session = Uuid::v4();
    $this->assertTrue($this->sessionStoreFactory()->get($this->server)->write($session, 'first'));

    $this->assertTrue($this->sessionStoreFactory()->get($this->server)->exists($session));
    $this->assertFalse($this->sessionStoreFactory()->get($other_server)->exists($session));
  }

  /**
   * Gets the session store factory service.
   */
  private function sessionStoreFactory(): SessionStoreFactory {
    $factory = $this->container->get('mcp_server.session_store.factory');
    $this->assertInstanceOf(SessionStoreFactory::class, $factory);
    return $factory;
  }

  /**
   * Reads the owner recorded for a session entry.
   */
  private function ownerOf(string $server_id, Uuid $id): int {
    $entry = $this->container
      ->get('keyvalue.expirable')
      ->get('tempstore.shared.mcp_sessions.' . $server_id)
      ->get($id->toRfc4122());
    $this->assertIsObject($entry);
    return (int) $entry->owner;
  }

}
