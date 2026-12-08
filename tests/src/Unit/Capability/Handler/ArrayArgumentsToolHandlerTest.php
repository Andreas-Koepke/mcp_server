<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Capability\Handler;

use Drupal\mcp_server\Capability\Handler\ArrayArgumentsToolHandler;
use Drupal\Tests\UnitTestCase;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ToolHandlerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests ArrayArgumentsToolHandler hands tool plugins arrays at every level.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(ArrayArgumentsToolHandler::class)]
final class ArrayArgumentsToolHandlerTest extends UnitTestCase {

  /**
   * Nested JSON objects reach the tool as arrays.
   */
  public function testNestedObjectsBecomeArrays(): void {
    $tool = new class() implements ToolHandlerInterface {

      /**
       * The arguments the tool received.
       *
       * @var array<string, mixed>
       */
      public array $arguments = [];

      /**
       * {@inheritdoc}
       */
      public function execute(array $arguments, ClientGateway $gateway): mixed {
        $this->arguments = $arguments;
        return NULL;
      }

    };

    (new ArrayArgumentsToolHandler($tool))->execute([
      'fields' => (object) [
        'title' => (object) ['value' => 'About us'],
        'tags' => [(object) ['name' => 'company'], 'news'],
        'meta' => new \stdClass(),
      ],
      'count' => 2,
    ], $this->createMock(ClientGateway::class));

    $this->assertSame([
      'fields' => [
        'title' => ['value' => 'About us'],
        'tags' => [['name' => 'company'], 'news'],
        'meta' => [],
      ],
      'count' => 2,
    ], $tool->arguments);
  }

}
