<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\Core\Session\AccountSwitcherInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Session\SessionStoreInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Uid\Uuid;

/**
 * Tests that session entries are owned by the user acting at write time.
 *
 * The session store is a shared service constructed before any request or
 * Drush command runs. Entry points that switch accounts afterwards, such as
 * the STDIO command running as a selected user, must see their account as the
 * owner rather than whoever was current when the container was built.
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
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Switching accounts after construction changes the recorded owner.
   */
  public function testOwnerFollowsAccountSwitches(): void {
    $store = $this->container->get('mcp_server.shared_tempstore_session_store');
    $this->assertInstanceOf(SessionStoreInterface::class, $store);
    $switcher = $this->container->get('account_switcher');
    $this->assertInstanceOf(AccountSwitcherInterface::class, $switcher);

    $anonymous_session = Uuid::v4();
    $this->assertTrue($store->write($anonymous_session, 'anonymous'));
    $this->assertSame(0, $this->ownerOf($anonymous_session));

    $account = $this->createUser();
    $switcher->switchTo($account);
    try {
      $switched_session = Uuid::v4();
      $this->assertTrue($store->write($switched_session, 'switched'));
      $this->assertSame((int) $account->id(), $this->ownerOf($switched_session));
      $this->assertSame('anonymous', $store->read($anonymous_session));
    }
    finally {
      $switcher->switchBack();
    }

    $restored_session = Uuid::v4();
    $this->assertTrue($store->write($restored_session, 'restored'));
    $this->assertSame(0, $this->ownerOf($restored_session));
  }

  /**
   * Reads the owner recorded for a session entry.
   */
  private function ownerOf(Uuid $id): int {
    $entry = $this->container
      ->get('keyvalue.expirable')
      ->get('tempstore.shared.mcp_sessions')
      ->get($id->toRfc4122());
    $this->assertIsObject($entry);
    return (int) $entry->owner;
  }

}
