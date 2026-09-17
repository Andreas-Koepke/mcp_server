<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Plugin;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server_test\Plugin\mcp_server\Tool\PermissionGatedTool;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Transport\StdioTransport;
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
   * The exposedTools() listing follows the given or current account.
   *
   * The drush mcp:tools listing reads this method without switching
   * accounts, so under Drush a permission-gated tool is absent until
   * account selection lands in
   * https://git.drupalcode.org/project/mcp_server/-/work_items/3585912.
   */
  public function testExposedToolsFollowsAccount(): void {
    $server = McpServer::load('default');
    $factory = $this->container->get('mcp_server.server.factory');
    $viewer = $this->createUser([], 'listing_viewer');
    $admin = $this->createUser([PermissionGatedTool::PERMISSION], 'listing_admin');

    $this->assertArrayNotHasKey('test_permission_gated', $factory->exposedTools($server, $viewer));
    $this->assertArrayHasKey('test_permission_gated', $factory->exposedTools($server, $admin));

    // NULL means the current user: anonymous here, as under Drush.
    $this->assertArrayNotHasKey('test_permission_gated', $factory->exposedTools($server));

    $switcher = $this->container->get('account_switcher');
    $switcher->switchTo($admin);
    try {
      $this->assertArrayHasKey('test_permission_gated', $factory->exposedTools($server));
    }
    finally {
      $switcher->switchBack();
    }
  }

  /**
   * Builds the server as the account and requests tools/list and tools/call.
   *
   * @return array{list<string>, array<string, mixed>}
   *   The tool names from tools/list and the raw tools/call response.
   */
  private function runSession(AccountInterface $account): array {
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
        'params' => ['name' => 'test_permission_gated', 'arguments' => []],
      ],
    ];
    // StdioTransport waits on stdin with stream_select(), which rejects
    // php://memory streams.
    $stdin = tmpfile();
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
