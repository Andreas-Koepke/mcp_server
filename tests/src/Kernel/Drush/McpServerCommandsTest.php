<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Drush;

use Drupal\Component\Plugin\Discovery\CachedDiscoveryInterface;
use Drupal\Component\Plugin\Discovery\DiscoveryTrait;
use Drupal\Core\Cache\DatabaseCacheTagsChecksum;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Drush\Commands\McpServerCommands;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\UserInterface;
use Drush\Log\DrushLoggerManager;
use Mcp\Server\Transport\StdioTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Log\AbstractLogger;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Tests that drush mcp:server runs the STDIO session as the given account.
 *
 * Drives the real SDK server over memory streams so the assertions cover the
 * whole path: the account switch happens before the server is built, tool
 * calls execute as that account, and the switch is undone on every exit.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerCommandsTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server', 'mcp_server_test'];

  /**
   * Log records captured from the command, as "level: message" strings.
   *
   * @var list<string>
   */
  private array $logRecords = [];

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    $container->register('mcp_server_test.plugin_manager')
      ->setSynthetic(TRUE);
    $container->register('mcp_server_test.request_scoped')
      ->setSynthetic(TRUE)
      ->addTag('mcp_server.request_scoped');
  }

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
   * A user named on the command line executes tool calls with their access.
   */
  public function testToolCallRunsAsNamedUser(): void {
    $editor = $this->createUser(['administer site configuration'], 'editor');

    $result = $this->callCurrentUserTool($this->runServer('editor'));

    $this->assertSame((int) $editor->id(), $result['uid']);
    $this->assertSame('editor', $result['name']);
    $this->assertTrue($result['permitted']);
    $this->assertContains(
      sprintf('notice: Starting MCP server with STDIO transport as user %d (editor).', $editor->id()),
      $this->logRecords,
    );
  }

  /**
   * A numeric argument selects the user by ID and access is theirs alone.
   */
  public function testToolCallRunsAsUserId(): void {
    $viewer = $this->createUser([], 'viewer');

    $result = $this->callCurrentUserTool($this->runServer((string) $viewer->id()));

    $this->assertSame((int) $viewer->id(), $result['uid']);
    $this->assertFalse($result['permitted']);
  }

  /**
   * Zero is an explicit anonymous session.
   */
  public function testZeroRunsAsAnonymous(): void {
    $result = $this->callCurrentUserTool($this->runServer('0'));

    $this->assertSame(0, $result['uid']);
    $this->assertFalse($result['permitted']);
  }

  /**
   * The original account is restored after the server stops.
   */
  public function testAccountRestoredAfterNormalExit(): void {
    $this->createUser([], 'editor');

    $this->runServer('editor');

    $this->assertSame(0, (int) $this->container->get('current_user')->id());
  }

  /**
   * Each message starts like a new web request.
   */
  public function testEachMessageStartsFreshRequest(): void {
    $this->createUser([], 'editor');
    $state = $this->container->get('state');
    $checksum = $this->container->get('cache_tags.invalidator.checksum');
    $config_factory = $this->container->get('config.factory');
    $memory = $this->container->get('entity.memory_cache');
    $state->set('mcp_server_test.value', 'before');
    $tag_checksum = $checksum->getCurrentChecksum(['mcp_server_test']);
    $settings = $config_factory->get('mcp_server.settings')->getRawData();
    $memory->set('mcp_server_test', 'loaded');
    $this->container->get('request_stack')->getCurrentRequest()->server->set('REQUEST_TIME', 1);
    $opted_in = new class() implements ResetInterface {

      /**
       * Whether reset() ran.
       */
      public bool $wasReset = FALSE;

      /**
       * {@inheritdoc}
       */
      public function reset(): void {
        $this->wasReset = TRUE;
      }

    };
    $this->container->set('mcp_server_test.request_scoped', $opted_in);
    $plugin_manager = new class() implements CachedDiscoveryInterface {

      use DiscoveryTrait;

      /**
       * Arguments of each useCaches() call.
       *
       * @var list<bool>
       */
      public array $useCaches = [];

      /**
       * {@inheritdoc}
       */
      public function getDefinitions() {
        return [];
      }

      /**
       * {@inheritdoc}
       */
      public function clearCachedDefinitions() {
        throw new \LogicException('Clearing would invalidate the discovery cache.');
      }

      /**
       * {@inheritdoc}
       */
      public function useCaches($use_caches = FALSE) {
        $this->useCaches[] = $use_caches;
      }

    };
    $this->container->set('mcp_server_test.plugin_manager', $plugin_manager);
    $user_storage = $this->container->get('entity_type.manager')->getStorage('user');

    $this->container->get('keyvalue')->get('state')->set('mcp_server_test.value', 'after');
    (new DatabaseCacheTagsChecksum($this->container->get('database')))->invalidateTags(['mcp_server_test']);
    $this->container->get('config.storage')->write('mcp_server.settings', ['server_name' => 'Renamed'] + $settings);
    $this->assertSame('before', $state->get('mcp_server_test.value'));
    $this->assertSame($tag_checksum, $checksum->getCurrentChecksum(['mcp_server_test']));
    $this->assertSame('Drupal MCP Server', $config_factory->get('mcp_server.settings')->get('server_name'));

    $this->runServer('editor');

    $this->assertSame('after', $state->get('mcp_server_test.value'));
    $this->assertNotSame($tag_checksum, $checksum->getCurrentChecksum(['mcp_server_test']));
    $this->assertSame('Renamed', $config_factory->get('mcp_server.settings')->get('server_name'));
    $this->assertFalse($memory->get('mcp_server_test'));
    $this->assertGreaterThan(1, $this->container->get('datetime.time')->getRequestTime());
    $this->assertTrue($opted_in->wasReset);
    $this->assertSame([[FALSE, TRUE], [FALSE, TRUE]], array_chunk($plugin_manager->useCaches, 2));
    $this->assertSame($user_storage, $this->container->get('entity_type.manager')->getStorage('user'));
  }

  /**
   * The original account is restored when the server throws.
   */
  public function testAccountRestoredAfterException(): void {
    $this->createUser([], 'editor');
    $command = $this->createCommand(new \RuntimeException('transport failed'));

    try {
      $command->server('editor');
      $this->fail('The transport failure should propagate.');
    }
    catch (\RuntimeException $e) {
      $this->assertSame('transport failed', $e->getMessage());
    }

    $this->assertSame(0, (int) $this->container->get('current_user')->id());
  }

  /**
   * An unknown account fails before the server is built.
   */
  public function testUnknownAccountFailsBeforeHandshake(): void {
    $command = $this->createCommand();

    try {
      $command->server('nobody');
      $this->fail('An unknown account should be rejected.');
    }
    catch (\InvalidArgumentException $e) {
      $this->assertSame('No user matches "nobody".', $e->getMessage());
    }

    $this->assertSame([], $this->logRecords);
    $this->assertSame(0, (int) $this->container->get('current_user')->id());
  }

  /**
   * A blocked account fails before the server is built.
   */
  public function testBlockedAccountFailsBeforeHandshake(): void {
    $blocked = $this->createUser([], 'blocked');
    $this->assertInstanceOf(UserInterface::class, $blocked);
    $blocked->block()->save();
    $command = $this->createCommand();

    try {
      $command->server('blocked');
      $this->fail('A blocked account should be rejected.');
    }
    catch (\InvalidArgumentException $e) {
      $this->assertSame(sprintf('User "blocked" (%d) is blocked.', $blocked->id()), $e->getMessage());
    }

    $this->assertSame([], $this->logRecords);
    $this->assertSame(0, (int) $this->container->get('current_user')->id());
  }

  /**
   * The interact hook never prompts when STDIN is not a terminal.
   */
  public function testInteractSkipsPromptWithoutTerminal(): void {
    $command = $this->createCommand(stdinIsTerminal: FALSE);
    $input = $this->createInput(NULL);

    $command->interactAccount($input);

    $this->assertNull($input->getArgument('account'));
  }

  /**
   * The interact hook leaves a supplied argument alone.
   *
   * @dataProvider providerSuppliedArguments
   */
  #[DataProvider('providerSuppliedArguments')]
  public function testInteractKeepsSuppliedArgument(string $account): void {
    $command = $this->createCommand(stdinIsTerminal: TRUE);
    $input = $this->createInput($account);

    $command->interactAccount($input);

    $this->assertSame($account, $input->getArgument('account'));
  }

  /**
   * Arguments the interact hook must not replace with the picker.
   *
   * @return array<string, array{string}>
   *   The account argument, keyed by case.
   */
  public static function providerSuppliedArguments(): array {
    return [
      'user name' => ['editor'],
      'anonymous session' => ['0'],
    ];
  }

  /**
   * Runs the server as the given account over a scripted client session.
   *
   * @return list<array<string, mixed>>
   *   The JSON-RPC messages the server wrote, decoded.
   */
  private function runServer(string $account): array {
    $messages = [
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
      [
        'jsonrpc' => '2.0',
        'id' => 2,
        'method' => 'tools/call',
        'params' => ['name' => 'test_current_user', 'arguments' => []],
      ],
    ];
    // StdioTransport waits on stdin with stream_select(), which rejects
    // php://memory streams.
    $stdin = tmpfile();
    $stdout = fopen('php://memory', 'r+');
    $this->assertIsResource($stdin);
    $this->assertIsResource($stdout);
    foreach ($messages as $message) {
      fwrite($stdin, json_encode($message, JSON_THROW_ON_ERROR) . "\n");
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
    $this->createCommand($transport)->server($account);

    $decoded = [];
    foreach (array_filter(explode("\n", $transport->captured)) as $line) {
      $decoded[] = json_decode($line, TRUE, 512, JSON_THROW_ON_ERROR);
    }
    return $decoded;
  }

  /**
   * Extracts the test_current_user result from the server's messages.
   *
   * @param list<array<string, mixed>> $messages
   *   Decoded JSON-RPC messages from the server.
   *
   * @return array{uid: int, name: string, permitted: bool}
   *   The tool's structured result.
   */
  private function callCurrentUserTool(array $messages): array {
    foreach ($messages as $message) {
      if (($message['id'] ?? NULL) === 2) {
        $this->assertArrayNotHasKey('error', $message, json_encode($message, JSON_THROW_ON_ERROR));
        $text = $message['result']['content'][0]['text'] ?? NULL;
        $this->assertIsString($text);
        $result = json_decode($text, TRUE, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($result);
        return $result;
      }
    }
    $this->fail('No tools/call response found in ' . json_encode($messages, JSON_THROW_ON_ERROR));
  }

  /**
   * Builds the command with a scripted transport and terminal state.
   *
   * @param \Mcp\Server\Transport\StdioTransport|\Throwable|null $transport
   *   The transport to run, or an exception createTransport() should throw.
   * @param bool $stdinIsTerminal
   *   What the command should believe about STDIN.
   */
  private function createCommand(StdioTransport|\Throwable|null $transport = NULL, bool $stdinIsTerminal = FALSE): McpServerCommands {
    $command = new class(
      $this->container->get('mcp_server.server.factory'),
      $this->container->get('account_switcher'),
      $this->container->get('entity_type.manager'),
      $this->container->get('event_dispatcher'),
      $this->container->get('mcp_server.stdio_request_scope'),
      $transport,
      $stdinIsTerminal,
    ) extends McpServerCommands {

      /**
       * Constructs the command with scripted transport and terminal state.
       */
      public function __construct(
        mixed $serverFactory,
        mixed $accountSwitcher,
        mixed $entityTypeManager,
        mixed $eventDispatcher,
        mixed $requestScope,
        private readonly StdioTransport|\Throwable|null $transport,
        private readonly bool $terminal,
      ) {
        parent::__construct($serverFactory, $accountSwitcher, $entityTypeManager, $eventDispatcher, $requestScope);
      }

      /**
       * {@inheritdoc}
       */
      protected function createTransport(): StdioTransport {
        if ($this->transport instanceof \Throwable) {
          throw $this->transport;
        }
        if ($this->transport === NULL) {
          throw new \LogicException('This test did not expect the server to run.');
        }
        return $this->transport;
      }

      /**
       * {@inheritdoc}
       */
      protected function stdinIsTerminal(): bool {
        return $this->terminal;
      }

    };

    $sink = function (string $record): void {
      $this->logRecords[] = $record;
    };
    $logger = new DrushLoggerManager();
    $logger->add('test', new class($sink) extends AbstractLogger {

      /**
       * Constructs the capturing logger.
       *
       * @param \Closure(string): void $sink
       *   Receives each record as "level: interpolated message".
       */
      public function __construct(private readonly \Closure $sink) {}

      /**
       * {@inheritdoc}
       */
      public function log($level, \Stringable|string $message, array $context = []): void {
        $placeholders = [];
        foreach ($context as $key => $value) {
          $placeholders['{' . $key . '}'] = (string) $value;
        }
        ($this->sink)($level . ': ' . strtr((string) $message, $placeholders));
      }

    });
    $command->setLogger($logger);
    $input = $this->createInput(NULL);
    $output = new BufferedOutput();
    $command->setInput($input);
    $command->setOutput($output);
    return $command;
  }

  /**
   * Builds console input carrying the account argument definition.
   */
  private function createInput(?string $account): ArrayInput {
    $definition = new InputDefinition([new InputArgument('account', InputArgument::OPTIONAL)]);
    return new ArrayInput($account === NULL ? [] : ['account' => $account], $definition);
  }

}
