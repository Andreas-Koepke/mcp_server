<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Traits;

use Drupal\Core\Session\AccountInterface;
use Mcp\Server\Transport\StdioTransport;

/**
 * Runs an MCP session against the built server over memory streams.
 *
 * Lets kernel tests assert what a client sees rather than the factory's
 * internals.
 */
trait StdioSessionTrait {

  /**
   * Builds the server as the account and sends the requests after initialize.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account the session runs as.
   * @param list<array<string, mixed>> $requests
   *   JSON-RPC requests, sent after the initialize handshake. Their ids must
   *   not be 1, which the handshake uses.
   *
   * @return array<int, array<string, mixed>>
   *   The responses keyed by request id.
   */
  protected function runStdioSession(AccountInterface $account, array $requests): array {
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
      ...$requests,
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
    foreach ($requests as $request) {
      if (isset($request['id'])) {
        $this->assertArrayHasKey($request['id'], $responses, $transport->captured);
      }
    }
    return $responses;
  }

}
