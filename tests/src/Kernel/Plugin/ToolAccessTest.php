<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_test\Plugin\mcp_server\Tool\PermissionGatedTool;
use Drupal\Tests\mcp_server\Kernel\Traits\StdioSessionTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ToolPluginInterface::checkAccess() gating tools/list and tools/call.
 *
 * Drives the built server over memory streams so the assertions cover what a
 * client sees rather than the factory's internals.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ToolAccessTest extends KernelTestBase {

  use StdioSessionTrait;
  use UserCreationTrait;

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
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['mcp_server']);
    // Keep uid 1 out of the way so created users do not get superuser access.
    $this->createUser([], 'superuser');
  }

  /**
   * A denied tool is absent from tools/list and not callable.
   */
  public function testDeniedToolIsHiddenAndNotCallable(): void {
    $viewer = $this->createUser([], 'viewer');

    [$list, $call] = $this->runSession($viewer);

    $this->assertNotContains('test_permission_gated', $list);
    $this->assertContains('test_no_input', $list);
    $this->assertArrayHasKey('error', $call);
    $this->assertStringContainsString('test_permission_gated', $call['error']['message']);
  }

  /**
   * An allowed tool is listed and executes as the acting account.
   */
  public function testAllowedToolIsListedAndCallable(): void {
    $editor = $this->createUser([PermissionGatedTool::PERMISSION], 'editor');

    [$list, $call] = $this->runSession($editor);

    $this->assertContains('test_permission_gated', $list);
    $this->assertArrayNotHasKey('error', $call);
    $text = $call['result']['content'][0]['text'] ?? NULL;
    $this->assertIsString($text);
    $this->assertSame(['uid' => (int) $editor->id()], json_decode($text, TRUE, 512, JSON_THROW_ON_ERROR));
  }

  /**
   * Builds the server as the account and requests tools/list and tools/call.
   *
   * @return array{list<string>, array<string, mixed>}
   *   The tool names from tools/list and the raw tools/call response.
   */
  private function runSession(AccountInterface $account): array {
    $responses = $this->runStdioSession($account, [
      ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'],
      [
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => 'test_permission_gated', 'arguments' => new \stdClass()],
      ],
    ]);

    $names = array_column($responses[2]['result']['tools'] ?? [], 'name');
    return [$names, $responses[3]];
  }

}
