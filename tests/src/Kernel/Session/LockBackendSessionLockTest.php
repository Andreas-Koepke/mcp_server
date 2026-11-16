<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Session;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Lock\DatabaseLockBackend;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpServer;
use Drupal\mcp_server\Session\LockBackendSessionLock;
use Drupal\mcp_server\Session\SessionStoreFactoryInterface;
use Drupal\mcp_server_lock_test\Plugin\mcp_server\Tool\HookedElicitingTool;
use Drupal\mcp_server_lock_test\Plugin\mcp_server\Tool\SuspendingTool;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\SessionStoreInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Uid\Uuid;

/**
 * Serializes MCP session requests through the SDK's session lock.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(LockBackendSessionLock::class)]
#[RunTestsInSeparateProcesses]
final class LockBackendSessionLockTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'mcp_server_test',
    'mcp_server_lock_test',
  ];

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    // KernelTestBase registers a lock backend that never blocks.
    $container->register('lock', DatabaseLockBackend::class)
      ->addArgument(new Reference('database'));
  }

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
   * Builds the default server over a session store that checks the lock.
   *
   * @param \Mcp\Server\Session\SessionStoreInterface|null $inner
   *   The store that keeps the data, or NULL for the default server's own.
   */
  private function useLockCheckingStore(?SessionStoreInterface $inner = NULL): LockCheckingSessionStore {
    $factory = $this->container->get('mcp_server.session_store.factory');
    $inner ??= $factory->get(McpServer::load('default'));
    $store = new LockCheckingSessionStore($inner, $this->container->get('lock'));
    $this->container->set('mcp_server.session_store.factory', new class($factory, $store) implements SessionStoreFactoryInterface {

      public function __construct(
        private readonly SessionStoreFactoryInterface $inner,
        private readonly SessionStoreInterface $store,
      ) {}

      /**
       * {@inheritdoc}
       */
      public function get(McpServer $server): SessionStoreInterface {
        return $this->store;
      }

      /**
       * {@inheritdoc}
       */
      public function deleteSessions(string $id): void {
        $this->inner->deleteSessions($id);
      }

    });
    return $store;
  }

  /**
   * Two tools eliciting on one session each get their own answer.
   *
   * Every session write after the session exists must happen under the
   * lock: the SDK saves the session as one blob, so an unlocked write can
   * drop an answer another request stored in the meantime.
   */
  public function testConcurrentElicitingToolsGetTheirOwnAnswers(): void {
    $store = $this->useLockCheckingStore();

    $session_id = $this->initialize(['elicitation' => new \stdClass()]);
    // Creating the session needs no lock: no other request knows its ID.
    $store->unlockedWrites = 0;

    $first = $this->callElicitingTool($session_id, 1);
    $second = $this->callElicitingTool($session_id, 2);
    [$first_request_id, $second_request_id] = $this->pendingRequestIds($store, $session_id);
    $this->answerElicitation($session_id, $first_request_id, 'teal');
    $this->answerElicitation($session_id, $second_request_id, 'plum');

    $second_wire = $this->send($second);
    $first_wire = $this->send($first);

    $this->assertStringContainsString('plum', $second_wire);
    $this->assertStringNotContainsString('teal', $second_wire);
    $this->assertStringContainsString('teal', $first_wire);
    $this->assertStringNotContainsString('plum', $first_wire);
    $this->assertSame(0, $store->unlockedWrites);
  }

  /**
   * A reply sent while a resumed tool saves its session is refused.
   *
   * The resumed save reads the session and writes it back whole, so a reply
   * stored between that read and write would be lost. Holding the lock from
   * the read through the write refuses the reply instead, and the client
   * sends it again.
   */
  public function testReplyDuringResumedSaveIsRefused(): void {
    $store = $this->useLockCheckingStore(new InMemorySessionStore());
    // Another process: its lock backend has its own owner, and does not
    // wait for a lock held by this one. The server is built per request, so
    // switching the backend the session lock uses switches the process the
    // next request runs in.
    $this_process_lock = $this->container->get('lock');
    $other_process_lock = new class($this->container->get('database')) extends DatabaseLockBackend {

      /**
       * {@inheritdoc}
       */
      public function wait($name, $delay = 30) {
        return !$this->lockMayBeAvailable($name);
      }

    };
    $process_lock = new SwitchableLockBackend($this_process_lock);
    $this->container->set('mcp_server.session_lock', new LockBackendSessionLock($process_lock, $this->container->get('database'), $this->container->get('datetime.time')));

    $session_id = $this->initialize(['elicitation' => new \stdClass()]);
    $first = $this->callElicitingTool($session_id, 1, 'test_hooked_eliciting');
    $second = $this->callElicitingTool($session_id, 2);
    [$first_request_id, $second_request_id] = $this->pendingRequestIds($store, $session_id);
    $this->answerElicitation($session_id, $first_request_id, 'teal');
    $status_during_save = NULL;
    // The next read after the answer is the resumed save loading the session.
    HookedElicitingTool::$afterAnswer = function () use ($store, $process_lock, $this_process_lock, $other_process_lock, $session_id, $second_request_id, &$status_during_save): void {
      $store->afterNextRead = function () use ($process_lock, $this_process_lock, $other_process_lock, $session_id, $second_request_id, &$status_during_save): void {
        $process_lock->inner = $other_process_lock;
        $status_during_save = $this->replyToElicitation($session_id, $second_request_id, 'plum')->getStatusCode();
        $process_lock->inner = $this_process_lock;
      };
    };

    $this->assertStringContainsString('teal', $this->send($first));
    $this->assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $status_during_save);

    $process_lock->inner = $other_process_lock;
    $this->answerElicitation($session_id, $second_request_id, 'plum');
    $this->assertStringContainsString('plum', $this->send($second));
  }

  /**
   * A request on a session another request keeps locked gets a 503.
   */
  public function testBusySessionAnswers503(): void {
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->method('acquire')->willReturn(FALSE);
    $lock->method('wait')->willReturn(TRUE);
    $this->container->set('mcp_server.session_lock', new LockBackendSessionLock($lock, $this->container->get('database'), $this->container->get('datetime.time')));

    $session_id = $this->initialize();
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/list', [], $session_id));

    $this->assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $response->getStatusCode());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertArrayHasKey('error', $body);
  }

  /**
   * Cases for testSuspendedToolLockUntilSent().
   *
   * @return array<string, array{bool}>
   *   Whether the tool suspends inside a transaction.
   */
  public static function suspensionProvider(): array {
    return [
      'outside a transaction' => [FALSE],
      'inside a transaction' => [TRUE],
    ];
  }

  /**
   * A suspended tool frees the session lock, unless a transaction is open.
   *
   * Free, the client's answer to the tool gets in. Inside a transaction a
   * release would not be seen by other requests, and the tool's rollback
   * would restore the semaphore row, so the lock stays held until the
   * transaction ends.
   *
   * @dataProvider suspensionProvider
   */
  #[DataProvider('suspensionProvider')]
  public function testSuspendedToolLockUntilSent(bool $in_transaction): void {
    $database = $this->container->get('database');
    SuspendingTool::$inTransaction = $in_transaction;
    SuspendingTool::$completed = FALSE;
    $session_id = $this->initialize();

    // Progress suspends the tool's Fiber until the response streams it.
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/call', [
      'name' => 'test_suspending',
      'arguments' => new \stdClass(),
      '_meta' => ['progressToken' => 'lock-test'],
    ], $session_id));
    $this->assertInstanceOf(StreamedResponse::class, $response);
    $this->assertFalse(SuspendingTool::$completed);
    $lock = $this->container->get('lock');
    $lock_name = LockBackendSessionLock::lockName(Uuid::fromString($session_id));
    $this->assertSame(!$in_transaction, $lock->lockMayBeAvailable($lock_name));

    $this->assertStringContainsString('Suspending tool finished', $this->send($response));
    $this->assertTrue(SuspendingTool::$completed);
    $this->assertFalse($database->inTransaction());
    $this->assertTrue($lock->lockMayBeAvailable($lock_name));
  }

  /**
   * Initializes a session and returns its ID.
   *
   * @param array<string, mixed> $capabilities
   *   The client capabilities.
   */
  private function initialize(array $capabilities = []): string {
    $response = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => (object) $capabilities,
      'clientInfo' => ['name' => 'lock-test', 'version' => '1.0'],
    ]));
    $session_id = (string) $response->headers->get('Mcp-Session-Id');
    $this->assertNotSame('', $session_id);
    return $session_id;
  }

  /**
   * Calls an eliciting tool, which suspends until the client answers.
   */
  private function callElicitingTool(string $session_id, int $id, string $tool = 'test_eliciting'): StreamedResponse {
    $response = $this->doRequest($this->buildJsonRpcRequest('tools/call', [
      'name' => $tool,
      'arguments' => new \stdClass(),
    ], $session_id, id: $id));
    $this->assertInstanceOf(StreamedResponse::class, $response);
    return $response;
  }

  /**
   * Returns the IDs of the requests the session awaits answers to.
   *
   * @return list<string>
   *   The request IDs, oldest first.
   */
  private function pendingRequestIds(LockCheckingSessionStore $store, string $session_id): array {
    $session = json_decode((string) $store->read(Uuid::fromString($session_id)), TRUE, 512, JSON_THROW_ON_ERROR);
    return array_keys($session['_mcp']['pending_requests']);
  }

  /**
   * Sends the client's answer to an elicitation request, which gets stored.
   */
  private function answerElicitation(string $session_id, string $request_id, string $color): void {
    $response = $this->replyToElicitation($session_id, $request_id, $color);
    $this->assertSame(Response::HTTP_ACCEPTED, $response->getStatusCode(), (string) $response->getContent());
  }

  /**
   * Sends the client's answer to an elicitation request.
   */
  private function replyToElicitation(string $session_id, string $request_id, string $color): Response {
    return $this->doRequest(Request::create('/mcp', 'POST', server: [
      'CONTENT_TYPE' => 'application/json',
      'HTTP_ACCEPT' => 'application/json, text/event-stream',
      'HTTP_MCP_SESSION_ID' => $session_id,
    ], content: json_encode([
      'jsonrpc' => '2.0',
      'id' => $request_id,
      'result' => ['action' => 'accept', 'content' => ['color' => $color]],
    ], JSON_THROW_ON_ERROR)));
  }

  /**
   * Sends a response and returns what it wrote.
   */
  private function send(Response $response): string {
    $wire = '';
    ob_start(static function (string $chunk) use (&$wire): string {
      $wire .= $chunk;
      return '';
    });
    try {
      $response->sendContent();
    }
    finally {
      ob_end_clean();
    }
    return $wire;
  }

}
