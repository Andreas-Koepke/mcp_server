<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Resource;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use Mcp\Schema\Content\TextResourceContents;
use Mcp\Schema\Enum\CacheScope;
use Mcp\Schema\Result\ReadResourceResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the ttlMs and cacheScope hints a resources/read result carries.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ResourceReadCacheHintsTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server', 'mcp_server_test'];

  /**
   * How many times the content callback ran.
   */
  private int $generated = 0;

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
   * Provides cacheability and the hints it must produce.
   *
   * @return array<string, array{int, list<string>, int, list<string>, int, int, \Mcp\Schema\Enum\CacheScope}>
   *   Content max-age and contexts, access max-age and contexts, the
   *   resource_max_ttl setting, then the expected ttlMs and cacheScope.
   */
  public static function cacheabilityProvider(): array {
    $forever = Cache::PERMANENT;
    $public = CacheScope::Public;
    $private = CacheScope::Private;
    return [
      'permanent content gets the ceiling' => [$forever, [], $forever, [], 300, 300_000, $public],
      'max-age below the ceiling' => [60, [], $forever, [], 300, 60_000, $public],
      'max-age above the ceiling' => [3600, [], $forever, [], 300, 300_000, $public],
      'uncacheable content' => [0, [], $forever, [], 300, 0, $public],
      'ceiling of zero' => [$forever, [], $forever, [], 0, 0, $public],
      'access expires first' => [$forever, [], 30, [], 300, 30_000, $public],
      'content varies by user' => [$forever, ['user'], $forever, [], 300, 300_000, $private],
      'content varies by language' => [$forever, ['languages:language_interface'], $forever, [], 300, 300_000, $private],
      'access varies by permissions' => [$forever, [], $forever, ['user.permissions'], 300, 300_000, $private],
    ];
  }

  /**
   * The hints follow the content and access cacheability, on hit and miss.
   *
   * @param int $max_age
   *   The content's max-age.
   * @param list<string> $contexts
   *   The content's cache contexts.
   * @param int $access_max_age
   *   The access result's max-age.
   * @param list<string> $access_contexts
   *   The access result's cache contexts.
   * @param int $max_ttl
   *   The resource_max_ttl setting, in seconds.
   * @param int $ttl_ms
   *   The expected ttlMs.
   * @param \Mcp\Schema\Enum\CacheScope $scope
   *   The expected cacheScope.
   *
   * @dataProvider cacheabilityProvider
   */
  #[DataProvider('cacheabilityProvider')]
  public function testHintsFollowCacheability(int $max_age, array $contexts, int $access_max_age, array $access_contexts, int $max_ttl, int $ttl_ms, CacheScope $scope): void {
    // Only an anonymous read can be public, so the scope here depends on the
    // cacheability alone.
    $this->setCurrentUser(new AnonymousUserSession());
    $this->config('mcp_server.settings')->set('resource_max_ttl', $max_ttl)->save();

    $access = AccessResult::allowed()
      ->addCacheContexts($access_contexts)
      ->setCacheMaxAge($access_max_age);
    // The second read is a cache hit for every cacheable case, so it checks
    // the hints survive storage.
    foreach ([1, 2] as $read) {
      $result = $this->read($max_age, $contexts, $access);
      $this->assertSame($ttl_ms, $result->ttlMs, "Read $read");
      $this->assertSame($scope, $result->cacheScope, "Read $read");
    }
    $this->assertSame($max_age === 0 || $access_max_age === 0 ? 2 : 1, $this->generated);
  }

  /**
   * A cache hit takes the max-age of the access result it was read with.
   */
  public function testHitTakesCurrentAccessMaxAge(): void {
    $this->read(Cache::PERMANENT, [], AccessResult::allowed());
    $result = $this->read(Cache::PERMANENT, [], AccessResult::allowed()->setCacheMaxAge(30));

    $this->assertSame(1, $this->generated);
    $this->assertSame(30_000, $result->ttlMs);
  }

  /**
   * A cache hit sends the time its entry has left, not the full max-age.
   */
  public function testHitSendsTimeLeft(): void {
    $this->assertSame(12_000, $this->read(12, [], AccessResult::allowed())->ttlMs);

    // Seven seconds later the entry is still valid, with five seconds left.
    // Core's time service reads REQUEST_TIME from the current request, and
    // from $_SERVER when there is none, as in Drupal 10's kernel tests.
    $request = $this->container->get('request_stack')->getCurrentRequest();
    $request->server->set('REQUEST_TIME', $request->server->get('REQUEST_TIME') + 7);
    $_SERVER['REQUEST_TIME'] = $request->server->get('REQUEST_TIME');
    $result = $this->read(12, [], AccessResult::allowed());

    $this->assertSame(1, $this->generated);
    $this->assertSame(5_000, $result->ttlMs);
  }

  /**
   * A 2026-07-28 client receives the hints, public only when anonymous.
   */
  public function testModernReadCarriesHints(): void {
    $account = $this->container->get('current_user')->getAccount();
    $uri = 'test://entity/' . $account->id();
    Role::create(['id' => RoleInterface::ANONYMOUS_ID, 'label' => 'Anonymous'])
      ->grantPermission('access mcp server')
      ->save();

    // The anonymous read stores the content, so the second read is a cache
    // hit: its scope has to come from the caller, not the stored entry.
    $this->setCurrentUser(new AnonymousUserSession());
    $anonymous = $this->readOverMcp($uri);
    $this->setCurrentUser($account);
    $authenticated = $this->readOverMcp($uri);

    // The test template's content is permanent and its access has no
    // contexts, so both get the installed 300 s ceiling.
    $this->assertSame(300_000, $anonymous['ttlMs']);
    $this->assertSame('public', $anonymous['cacheScope']);
    $this->assertSame(300_000, $authenticated['ttlMs']);
    // A shared cache could hand it to a caller without 'access mcp server'.
    $this->assertSame('private', $authenticated['cacheScope']);
  }

  /**
   * Reads a resource over /mcp on protocol 2026-07-28.
   *
   * @param string $uri
   *   The resource URI.
   *
   * @return array<string, mixed>
   *   The JSON-RPC result.
   */
  private function readOverMcp(string $uri): array {
    $request = $this->buildJsonRpcRequest('resources/read', [
      'uri' => $uri,
      '_meta' => [
        'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
        'io.modelcontextprotocol/clientCapabilities' => new \stdClass(),
      ],
    ], protocol_version: '2026-07-28');
    $request->headers->set('Mcp-Method', 'resources/read');
    $request->headers->set('Mcp-Name', $uri);

    $response = $this->doRequest($request);

    $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    $this->assertSame($uri, $body['result']['contents'][0]['uri'], (string) $response->getContent());
    return $body['result'];
  }

  /**
   * Reads the test://hints resource through the resource content cache.
   *
   * @param int $max_age
   *   The content's max-age.
   * @param list<string> $contexts
   *   The content's cache contexts.
   * @param \Drupal\Core\Access\AccessResult $access
   *   The access result to read with.
   */
  private function read(int $max_age, array $contexts, AccessResult $access): ReadResourceResult {
    $result = $this->container->get('mcp_server.resource_content_cache')->generate(
      'test://hints',
      static fn () => $access,
      function () use ($max_age, $contexts): CacheableResourceContent {
        $this->generated++;
        return CacheableResourceContent::fromArray(
          ['uri' => 'test://hints', 'mimeType' => 'text/plain', 'text' => 'Hints'],
          (new CacheableMetadata())->addCacheContexts($contexts)->setCacheMaxAge($max_age),
        );
      },
    );
    $contents = $result->contents[0];
    $this->assertInstanceOf(TextResourceContents::class, $contents);
    $this->assertSame('Hints', $contents->text);
    return $result;
  }

}
