<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Mcp\Event\RequestEvent;
use Mcp\Server\Transport\StdioTransport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a stdio session moves the request time forward per request.
 *
 * `drush mcp:server` keeps one process, and one request, for the whole
 * client session. Writes made late in the session must not carry the time
 * the session started.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class StdioRequestTimeTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * Every request an hour into the session sees the current time.
   */
  public function testRequestTimeFollowsMessages(): void {
    $this->installConfig(['mcp_server']);
    // Core's time service reads REQUEST_TIME from the current request, and
    // from $_SERVER when there is none.
    $started = time() - 3600;
    $request = $this->container->get('request_stack')->getCurrentRequest();
    $request->server->set('REQUEST_TIME', $started);
    $_SERVER['REQUEST_TIME'] = $started;

    // Record, per request id, the time each request moved to, then backdate
    // it again so the next request has to move it on its own.
    $seen = [];
    $this->container->get('event_dispatcher')->addListener(RequestEvent::class, static function (RequestEvent $event) use ($request, $started, &$seen): void {
      $seen[$event->getRequest()->getId()] = [$request->server->get('REQUEST_TIME'), $_SERVER['REQUEST_TIME']];
      $request->server->set('REQUEST_TIME', $started);
      $_SERVER['REQUEST_TIME'] = $started;
    }, -1000);

    $before = time();
    $this->runStdioSession([
      [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
          'protocolVersion' => '2025-11-25',
          'capabilities' => [],
          'clientInfo' => ['name' => 'test', 'version' => '1.0'],
        ],
      ],
      ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'],
      ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'ping'],
    ]);

    // Both initialize (1) and ping (2) moved the time, not only the first.
    foreach ([1, 2] as $id) {
      $this->assertArrayHasKey($id, $seen);
      [$request_time, $server_time] = $seen[$id];
      $this->assertGreaterThanOrEqual($before, $request_time);
      $this->assertGreaterThanOrEqual($before, $server_time);
    }
  }

  /**
   * Runs the MCP server over stdio until it has read every message.
   *
   * @param list<array<string, mixed>> $messages
   *   The JSON-RPC messages the client sends.
   */
  private function runStdioSession(array $messages): void {
    // StdioTransport waits on stdin with stream_select(), which rejects
    // php://memory streams.
    $stdin = tmpfile();
    $this->assertIsResource($stdin);
    foreach ($messages as $message) {
      fwrite($stdin, json_encode($message, JSON_THROW_ON_ERROR) . "\n");
    }
    // Trailing blank lines give the transport loop extra iterations to flush
    // the last response before it reaches EOF.
    fwrite($stdin, "\n\n\n");
    rewind($stdin);
    $stdout = fopen('php://memory', 'w');
    $this->assertIsResource($stdout);

    $this->container->get('mcp_server.server.factory')->create(McpServer::load('default'))->run(new StdioTransport($stdin, $stdout));
  }

}
