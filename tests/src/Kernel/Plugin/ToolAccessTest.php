<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_test\Plugin\mcp_server\Tool\PermissionGatedTool;
use Drupal\mcp_server_tool_access_test\Hook\TestToolAccessHooks;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Transport\StdioTransport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests tool access checks gating tools/list and tools/call.
 *
 * Covers ToolPluginInterface::checkAccess() and how
 * hook_mcp_server_tool_access() combines with it.
 *
 * Drives the built server over memory streams so the assertions cover what a
 * client sees rather than the factory's internals.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ToolAccessTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_test',
    'mcp_server_tool_access_test',
  ];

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
    TestToolAccessHooks::$results = [];
    TestToolAccessHooks::$accounts = [];
  }

  /**
   * A denied tool is absent from tools/list and not callable.
   */
  public function testDeniedToolIsHiddenAndNotCallable(): void {
    $viewer = $this->createUser([], 'viewer');

    [$list, $call] = $this->runSession($viewer, 'test_permission_gated');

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

    [$list, $call] = $this->runSession($editor, 'test_permission_gated');

    $this->assertContains('test_permission_gated', $list);
    $this->assertArrayNotHasKey('error', $call);
    $text = $call['result']['content'][0]['text'] ?? NULL;
    $this->assertIsString($text);
    $this->assertSame(['uid' => (int) $editor->id()], json_decode($text, TRUE, 512, JSON_THROW_ON_ERROR));
  }

  /**
   * The access hook can hide a tool but never reveal one the plugin denies.
   */
  public function testAccessHookOnlyNarrowsVisibility(): void {
    $viewer = $this->createUser([], 'viewer');

    $this->assertHookResultHidesTool($viewer, AccessResult::forbidden());
    // Unlike entity access hooks, neutral is not "no opinion": NULL is.
    $this->assertHookResultHidesTool($viewer, AccessResult::neutral());

    TestToolAccessHooks::$results = [
      'test_no_input' => AccessResult::allowed(),
      'test_permission_gated' => AccessResult::allowed(),
    ];
    [$list, $call] = $this->runSession($viewer, 'test_permission_gated');

    $this->assertContains('test_no_input', $list);
    $this->assertNotContains('test_permission_gated', $list);
    $this->assertArrayHasKey('error', $call);
    $this->assertSame((int) $viewer->id(), TestToolAccessHooks::$accounts['test_no_input']);
  }

  /**
   * Asserts that a hook result hides a tool the plugin itself allows.
   */
  private function assertHookResultHidesTool(AccountInterface $account, AccessResultInterface $result): void {
    TestToolAccessHooks::$results = ['test_no_input' => $result];

    [$list, $call] = $this->runSession($account, 'test_no_input');

    $this->assertNotContains('test_no_input', $list);
    // Tools the hook has no opinion on keep the plugin's own decision.
    $this->assertContains('test_echo', $list);
    $this->assertArrayHasKey('error', $call);
    $this->assertStringContainsString('test_no_input', $call['error']['message']);
  }

  /**
   * Builds the server as the account and requests tools/list and tools/call.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account the server acts as.
   * @param string $tool_name
   *   The tool to call after listing.
   *
   * @return array{list<string>, array<string, mixed>}
   *   The tool names from tools/list and the raw tools/call response.
   */
  private function runSession(AccountInterface $account, string $tool_name): array {
    $requests = [
      [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
          'protocolVersion' => '2024-11-05',
          'capabilities' => [],
          'clientInfo' => ['name' => 'test', 'version' => '1.0'],
        ],
      ],
      ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'],
      ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'],
      [
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => $tool_name, 'arguments' => []],
      ],
    ];
    $stdin = fopen('php://memory', 'r+');
    $stdout = fopen('php://memory', 'r+');
    $this->assertIsResource($stdin);
    $this->assertIsResource($stdout);
    foreach ($requests as $request) {
      fwrite($stdin, json_encode($request, JSON_THROW_ON_ERROR) . "\n");
    }
    // Trailing blank lines give the transport loop extra iterations to flush
    // the last response before it reaches EOF.
    fwrite($stdin, "\n\n\n");
    rewind($stdin);

    // Server::run() closes the transport streams, so capture STDOUT before
    // the SDK gets to it.
    $transport = new class($stdin, $stdout) extends StdioTransport {

      /**
       * Everything the server wrote to STDOUT before the stream was closed.
       */
      public string $captured = '';

      /**
       * The STDOUT stream, kept because the parent's copy is private.
       *
       * @var resource
       */
      private $stdout;

      /**
       * Constructs the capturing transport.
       *
       * @param resource $stdin
       *   The client-to-server stream.
       * @param resource $stdout
       *   The server-to-client stream.
       */
      public function __construct($stdin, $stdout) {
        parent::__construct($stdin, $stdout);
        $this->stdout = $stdout;
      }

      /**
       * {@inheritdoc}
       */
      public function close(): void {
        $this->captured = (string) stream_get_contents($this->stdout, offset: 0);
        parent::close();
      }

    };
    // Both entry points switch before building and stay switched for the
    // whole session, so the build-time gate and execute() see one account.
    $switcher = $this->container->get('account_switcher');
    $switcher->switchTo($account);
    try {
      $this->container->get('mcp_server.server.factory')->create()->run($transport);
    }
    finally {
      $switcher->switchBack();
    }

    $responses = [];
    foreach (array_filter(explode("\n", $transport->captured)) as $line) {
      $message = json_decode($line, TRUE, 512, JSON_THROW_ON_ERROR);
      if (isset($message['id'])) {
        $responses[$message['id']] = $message;
      }
    }
    $this->assertArrayHasKey(2, $responses, $transport->captured);
    $this->assertArrayHasKey(3, $responses, $transport->captured);

    $names = array_column($responses[2]['result']['tools'] ?? [], 'name');
    return [$names, $responses[3]];
  }

}
