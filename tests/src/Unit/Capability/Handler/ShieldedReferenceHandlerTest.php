<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Capability\Handler;

use Drupal\mcp_server\Capability\Handler\ShieldedReferenceHandler;
use Drupal\Tests\UnitTestCase;
use Mcp\Server\Capability\Registry\ElementReference;
use Mcp\Server\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests ShieldedReferenceHandler hands plugins arrays at every level.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(ShieldedReferenceHandler::class)]
final class ShieldedReferenceHandlerTest extends UnitTestCase {

  /**
   * Nested JSON objects reach the handler as arrays.
   */
  public function testNestedObjectsBecomeArrays(): void {
    $inner = new class() implements ReferenceHandlerInterface {

      /**
       * The arguments the handler received.
       *
       * @var array<string, mixed>
       */
      public array $arguments = [];

      /**
       * {@inheritdoc}
       */
      public function handle(ElementReference $reference, array $arguments): mixed {
        $this->arguments = $arguments;
        return NULL;
      }

    };
    $session = new Session(new InMemorySessionStore());

    (new ShieldedReferenceHandler($inner))->handle(new ElementReference('about_us'), [
      'fields' => (object) [
        'title' => (object) ['value' => 'About us'],
        'tags' => [(object) ['name' => 'company'], 'news'],
        'meta' => new \stdClass(),
      ],
      'count' => 2,
      '_session' => $session,
    ]);

    $this->assertSame([
      'fields' => [
        'title' => ['value' => 'About us'],
        'tags' => [['name' => 'company'], 'news'],
        'meta' => [],
      ],
      'count' => 2,
      '_session' => $session,
    ], $inner->arguments);
  }

}
