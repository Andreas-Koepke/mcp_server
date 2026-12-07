<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\McpServerFactory;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Mcp\Server\Transport\StdioTransport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests how tool definitions reach the wire in tools/list.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[CoversClass(McpServerFactory::class)]
#[RunTestsInSeparateProcesses]
final class ToolSchemaNormalizationTest extends KernelTestBase {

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
    // Keep uid 1 out of the way so the session user is a plain account.
    $this->createUser([], 'superuser');
  }

  /**
   * Nested empty `properties` maps must serialize as `{}`, never `[]`.
   */
  public function testNestedEmptyObjectSchemasSerializeAsObjects(): void {
    $raw = $this->listToolsRaw();

    // Nowhere in the tools/list payload may an empty array stand in for a
    // schema object.
    $this->assertDoesNotMatchRegularExpression('/"properties"\s*:\s*\[\]/', $raw);
    $this->assertDoesNotMatchRegularExpression('/"(items|additionalProperties)"\s*:\s*\[\]/', $raw);

    $nested = NULL;
    foreach (json_decode($raw, FALSE, 512, JSON_THROW_ON_ERROR)->result->tools as $tool) {
      if ($tool->name === 'test_nested_schema') {
        $nested = $tool;
        break;
      }
    }
    $this->assertNotNull($nested, 'The nested-schema fixture tool is listed.');

    // Decoding without assoc keeps `{}` and `[]` distinguishable.
    $properties = $nested->inputSchema->properties;
    $this->assertInstanceOf(\stdClass::class, $properties->opts->properties);
    $this->assertInstanceOf(\stdClass::class, $properties->tags->items->properties);
    $this->assertInstanceOf(\stdClass::class, $properties->extra->additionalProperties->properties);
    $this->assertInstanceOf(\stdClass::class, $properties->choice->anyOf[0]->properties);
    $this->assertInstanceOf(\stdClass::class, $nested->inputSchema->{'$defs'}->empty->properties);
    $this->assertInstanceOf(\stdClass::class, $properties->blob->contentSchema->properties);
    $this->assertInstanceOf(\stdClass::class, $nested->inputSchema->dependencies->opts->properties);

    // Populated maps, combinator lists, and references keep their shape.
    $this->assertSame('object', $nested->inputSchema->type);
    $this->assertSame('string', $properties->choice->anyOf[1]->type);
    $this->assertSame('#/$defs/empty', $properties->ref->{'$ref'});
    // A property-name dependency list is not a schema and must stay a list.
    $this->assertSame(['opts'], $nested->inputSchema->dependencies->tags);
  }

  /**
   * An \ArrayObject properties map, as Tool API writes it, is still listed.
   */
  public function testArrayObjectPropertiesAreListedAsObject(): void {
    $tools = json_decode($this->listToolsRaw(), FALSE, 512, JSON_THROW_ON_ERROR)->result->tools;
    $listed = array_values(array_filter(
      $tools,
      static fn (\stdClass $tool): bool => $tool->name === 'test_array_object_input',
    ));

    $this->assertCount(1, $listed);
    $this->assertInstanceOf(\stdClass::class, $listed[0]->inputSchema->properties);
  }

  /**
   * Titles and descriptions are plain text, not HTML-escaped markup.
   */
  public function testTitleAndDescriptionArePlainText(): void {
    $tools = json_decode($this->listToolsRaw(), FALSE, 512, JSON_THROW_ON_ERROR)->result->tools;
    $listed = array_values(array_filter(
      $tools,
      static fn (\stdClass $tool): bool => $tool->name === 'test_placeholder_text',
    ));

    $this->assertCount(1, $listed);
    $this->assertSame('Upload "attachment"', $listed[0]->title);
    $this->assertSame('Takes "file" as <list> & more.', $listed[0]->description);
  }

  /**
   * Runs an initialize + tools/list session and returns the raw list response.
   */
  private function listToolsRaw(): string {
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
    $switcher = $this->container->get('account_switcher');
    $switcher->switchTo($this->createUser());
    try {
      $this->container->get('mcp_server.server.factory')->create()->run($transport);
    }
    finally {
      $switcher->switchBack();
    }

    foreach (array_filter(explode("\n", $transport->captured)) as $line) {
      $message = json_decode($line, TRUE, 512, JSON_THROW_ON_ERROR);
      if (($message['id'] ?? NULL) === 2) {
        return $line;
      }
    }
    $this->fail('No tools/list response was captured: ' . $transport->captured);
  }

}
