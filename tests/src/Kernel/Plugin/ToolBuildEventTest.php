<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\mcp_server\Kernel\Traits\StdioSessionTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\mcp_server_tool_name_test\EventSubscriber\TestToolNameSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests renaming tools through the tool build event.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ToolBuildEventTest extends KernelTestBase {

  use StdioSessionTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_test',
    'mcp_server_tool_name_test',
  ];

  /**
   * The account the sessions run as.
   */
  private AccountInterface $account;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['mcp_server']);
    // Uid 1 passes every access check, so only the names decide the result.
    $this->account = $this->createUser();
    TestToolNameSubscriber::$names = [];
  }

  /**
   * Exercises a rename, a cached name, a taken name and an invalid name.
   */
  public function testRenames(): void {
    $this->assertRenamedToolIsListedAndCallable();
    $this->assertNameIsKeptUntilCacheRebuild();
    $this->assertTakenNameIsPublishedOnce();
    $this->assertInvalidNameIsNotPublished();
  }

  /**
   * A renamed tool is listed and called under its new name only.
   */
  private function assertRenamedToolIsListedAndCallable(): void {
    $this->setNames(['test_no_input' => 'no_input']);

    $manager = $this->container->get('plugin.manager.mcp_server.tool');
    $this->assertSame('no_input', $manager->getPublishedName($manager->getDefinition('test_no_input')));

    [$list, $call] = $this->runSession('no_input');
    $this->assertContains('no_input', $list);
    $this->assertNotContains('test_no_input', $list);
    $this->assertArrayNotHasKey('error', $call);
    $this->assertStringContainsString('noop', $call['result']['content'][0]['text'] ?? '');
  }

  /**
   * A subscriber's new names apply only after the definitions are rebuilt.
   */
  private function assertNameIsKeptUntilCacheRebuild(): void {
    TestToolNameSubscriber::$names = ['test_no_input' => 'other_name'];

    [$list] = $this->runSession('no_input');
    $this->assertContains('no_input', $list);
    $this->assertNotContains('other_name', $list);
  }

  /**
   * Two tools renamed to the same name publish one tool under it.
   */
  private function assertTakenNameIsPublishedOnce(): void {
    $this->setNames([
      'test_no_input' => 'shared',
      'test_current_user' => 'shared',
    ]);

    [$list] = $this->runSession('shared');
    $this->assertCount(1, array_keys($list, 'shared', TRUE));
    $this->assertNotContains('test_no_input', $list);
    $this->assertNotContains('test_current_user', $list);
  }

  /**
   * A name that fails MCP name validation is not published.
   */
  private function assertInvalidNameIsNotPublished(): void {
    $this->setNames(['test_no_input' => 'no input']);

    [$list] = $this->runSession('test_echo');
    $this->assertNotContains('no input', $list);
    $this->assertNotContains('test_no_input', $list);
    $this->assertContains('test_echo', $list);
  }

  /**
   * Sets the subscriber's names and rebuilds the tool definitions.
   *
   * @param array<string, string> $names
   *   New names keyed by plugin ID.
   */
  private function setNames(array $names): void {
    TestToolNameSubscriber::$names = $names;
    $this->container->get('plugin.manager.mcp_server.tool')->clearCachedDefinitions();
  }

  /**
   * Runs a session that lists the tools and calls one by name.
   *
   * @return array{list<string>, array<string, mixed>}
   *   The tool names from tools/list and the raw tools/call response.
   */
  private function runSession(string $call_name): array {
    $responses = $this->runStdioSession($this->account, [
      ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'],
      [
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => $call_name, 'arguments' => new \stdClass()],
      ],
    ]);

    $names = array_column($responses[2]['result']['tools'] ?? [], 'name');
    return [$names, $responses[3]];
  }

}
