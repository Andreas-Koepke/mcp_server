<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Resource;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Schema\Content\TextResourceContents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that cached resource content varies by its cache contexts.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class ResourceContentCacheTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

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
    // Keep uid 1 out of the way so created users are ordinary accounts.
    $this->createUser([], 'superuser');
  }

  /**
   * Provides the cache contexts of the access result.
   *
   * @return array<string, array{list<string>}>
   *   The access result's cache contexts.
   */
  public static function accessCacheContextsProvider(): array {
    return [
      'access without contexts' => [[]],
      'access varies by permissions' => [['user.permissions']],
    ];
  }

  /**
   * Each caller gets the variation for their own context values.
   *
   * @param list<string> $access_contexts
   *   The access result's cache contexts. The stored variation must vary by
   *   them too, or the variation cache refuses to store it.
   *
   * @dataProvider accessCacheContextsProvider
   */
  #[DataProvider('accessCacheContextsProvider')]
  public function testContentVariesByCacheContext(array $access_contexts): void {
    $alice = $this->createUser([], 'alice');
    $bob = $this->createUser([], 'bob');

    $this->setCurrentUser($alice);
    $this->assertSame('Hello alice', $this->read(access_contexts: $access_contexts));

    $this->setCurrentUser($bob);
    $this->assertSame('Hello bob', $this->read(access_contexts: $access_contexts));

    // Both variations are now cached, so neither is generated again.
    $this->setCurrentUser($alice);
    $this->assertSame('Hello alice', $this->read(access_contexts: $access_contexts));
    $this->setCurrentUser($bob);
    $this->assertSame('Hello bob', $this->read(access_contexts: $access_contexts));
    $this->assertSame(2, $this->generated);
  }

  /**
   * A URI that spells another caller's cache ID does not reach their entry.
   */
  public function testUriCannotAddressAnotherVariation(): void {
    $alice = $this->createUser([], 'alice');
    $bob = $this->createUser([], 'bob');

    $this->setCurrentUser($alice);
    $this->assertSame('Hello alice', $this->read());

    // The variation cache joins keys and context keys with ':'.
    $this->setCurrentUser($bob);
    $this->assertSame('Hello bob', $this->read('test://greeting:[user]=' . $alice->id()));
    $this->assertSame(2, $this->generated);
  }

  /**
   * Content with max-age 0 is generated on every read.
   */
  public function testUncacheableContentIsNotStored(): void {
    $this->setCurrentUser($this->createUser([], 'alice'));

    $this->read(max_age: 0);
    $this->read(max_age: 0);

    $this->assertSame(2, $this->generated);
  }

  /**
   * Reads a resource whose content greets the current user.
   *
   * @param string $uri
   *   The resource URI.
   * @param int $max_age
   *   The content's max-age.
   * @param list<string> $access_contexts
   *   The access result's cache contexts.
   */
  private function read(string $uri = 'test://greeting', int $max_age = Cache::PERMANENT, array $access_contexts = []): string {
    $result = $this->container->get('mcp_server.resource_content_cache')->generate(
      $uri,
      static fn () => AccessResult::allowed()->addCacheContexts($access_contexts),
      function () use ($uri, $max_age): CacheableResourceContent {
        $this->generated++;
        $name = $this->container->get('current_user')->getAccountName();
        return CacheableResourceContent::fromArray(
          ['uri' => $uri, 'mimeType' => 'text/plain', 'text' => "Hello $name"],
          (new CacheableMetadata())->addCacheContexts(['user'])->setCacheMaxAge($max_age),
        );
      },
    );
    $contents = $result->contents[0];
    $this->assertInstanceOf(TextResourceContents::class, $contents);
    return $contents->text;
  }

}
