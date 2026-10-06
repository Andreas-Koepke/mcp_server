<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\BrowserTestBase;
use GuzzleHttp\Psr7\Utils;
use Mcp\Schema\Extension\Apps\McpApps;
use Mcp\Server\Transport\StreamableHttpTransport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\StreamInterface;

/**
 * Functional coverage for the core MCP server runtime.
 *
 * Scope limited to module-owned behavior: session init, prompt listing, core
 * tool discovery, and prompt capabilities. Exercises the `mcp_server_test`
 * fixture module rather than any optional submodule.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpServerFunctionalTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
    'system',
    'config',
    'node',
    'path',
    'path_alias',
    'field',
    'text',
    'filter',
    'jsonapi',
    'serialization',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->container->get('module_installer')
      ->install(['mcp_server', 'mcp_server_test']);
    $this->container = \Drupal::getContainer();
    $this->container->get('cache.discovery')->deleteAll();
    $this->container->get('plugin.manager.mcp_server.tool')
      ->clearCachedDefinitions();
    $this->container
      ->get('plugin.manager.mcp_server.argument_completion_provider')
      ->clearCachedDefinitions();
    $this->container
      ->get('plugin.manager.mcp_server.resource_template_provider')
      ->clearCachedDefinitions();

    user_role_grant_permissions('anonymous', [
      'access content',
      'access mcp server',
      'access mcp server prompts',
      'access mcp server tools',
    ]);
  }

  /**
   * Exercises end-to-end MCP workflows in a single installation.
   */
  public function testEndToEndWorkflows(): void {
    $this->assertPromptWithArgumentsRegistered();
    $this->assertPromptWithoutArgumentsStillWorks();
    $this->assertPromptGetPreservesAlternatingRoleMessages();
    $this->assertCoreToolIsDiscoverable();
    $this->assertNoInputToolYieldsObjectProperties();
    $this->assertToolCallReturnsPluginResult();
    $this->assertPromptArgumentCompletion();
    $this->assertResourceArgumentCompletion();
    $this->assertElicitationAnswerResumesToolPromptly();
    $this->assertMultiRoundElicitationCarriesEarlierAnswers();
  }

  /**
   * Prompts with arguments surface through prompts/list with their arguments.
   */
  private function assertPromptWithArgumentsRegistered(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('prompts/list', [], 100, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('prompts', $body['result']);
    $this->assertNotEmpty($body['result']['prompts']);

    $first_prompt = $body['result']['prompts'][0];
    $this->assertArrayHasKey('name', $first_prompt);
    $this->assertArrayHasKey('description', $first_prompt);
    $this->assertArrayHasKey('arguments', $first_prompt);
  }

  /**
   * A prompt without arguments still appears with an empty arguments array.
   */
  private function assertPromptWithoutArgumentsStillWorks(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('prompts/list', [], 101, $session_id);

    $found = NULL;
    foreach ($body['result']['prompts'] as $prompt) {
      if ($prompt['name'] === 'test_no_args') {
        $found = $prompt;
        break;
      }
    }

    $this->assertNotNull($found);
    $this->assertIsArray($found['arguments']);
    $this->assertEmpty($found['arguments']);
  }

  /**
   * Prompt get returns ordered role/content messages with typed content.
   */
  private function assertPromptGetPreservesAlternatingRoleMessages(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('prompts/get', [
      'name' => 'test_alternating_roles',
      'arguments' => [],
    ], 102, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('messages', $body['result']);
    $this->assertCount(4, $body['result']['messages']);

    $expected_roles = ['user', 'user', 'assistant', 'user'];
    $expected_text = [
      'First user instruction.',
      'Second user instruction.',
      'Assistant context.',
      'Third user instruction.',
    ];

    foreach ($body['result']['messages'] as $index => $message) {
      $this->assertSame($expected_roles[$index], $message['role']);
      $this->assertSame('text', $message['content']['type']);
      $this->assertSame($expected_text[$index], $message['content']['text']);
    }
  }

  /**
   * A core tool plugin is discoverable via tools/list.
   */
  private function assertCoreToolIsDiscoverable(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('tools/list', [], 200, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('tools', $body['result']);

    $echo_tool = NULL;
    foreach ($body['result']['tools'] as $tool) {
      if ($tool['name'] === 'test_echo') {
        $echo_tool = $tool;
        break;
      }
    }

    $this->assertNotNull($echo_tool, 'Core tool should be discoverable');
    $this->assertArrayHasKey('inputSchema', $echo_tool);
    $this->assertArrayHasKey('message', $echo_tool['inputSchema']['properties'] ?? []);
    $this->assertSame([
      'ui' => ['resourceUri' => 'ui://test/app'],
      'test/custom' => 7,
    ], $echo_tool['_meta']);
  }

  /**
   * A tool with no inputs serializes its schema properties as {}, not [].
   *
   * MCP requires inputSchema.properties to be a JSON object. An empty PHP array
   * encodes to [], so the factory must normalize it. json_decode collapses {}
   * and [] to the same PHP array, so the regression is only visible on the wire
   * string.
   */
  private function assertNoInputToolYieldsObjectProperties(): void {
    $session_id = $this->initializeMcpSession();
    $raw = $this->callMcpRaw('tools/list', [], 201, $session_id);

    $this->assertMatchesRegularExpression('/"properties"\s*:\s*\{\}/', $raw);
    $this->assertDoesNotMatchRegularExpression(
      '/"properties"\s*:\s*\[\]/',
      $raw,
    );

    $no_input = NULL;
    foreach (Json::decode($raw)['result']['tools'] as $tool) {
      if ($tool['name'] === 'test_no_input') {
        $no_input = $tool;
        break;
      }
    }

    $this->assertNotNull(
      $no_input,
      'No-input core tool should be discoverable',
    );
    $this->assertSame('object', $no_input['inputSchema']['type']);
  }

  /**
   * A tools/call request reaches the tool plugin and returns its result.
   *
   * Guards the dispatch path from the SDK into ToolPluginInterface::execute().
   * The SDK rejected our handler shape before with a -32603, and its 0.x
   * minors ship BC breaks, so this must pass on every supported SDK version.
   */
  private function assertToolCallReturnsPluginResult(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('tools/call', [
      'name' => 'test_echo',
      'arguments' => ['message' => 'hello', 'prefix' => 'mcp'],
    ], 202, $session_id);

    $this->assertArrayNotHasKey('error', $body);
    $this->assertFalse($body['result']['isError']);

    $expected_result = [
      'success' => TRUE,
      'message' => 'mcp: hello',
      'data' => ['echo' => 'mcp: hello'],
    ];
    $this->assertSame($expected_result, $body['result']['structuredContent']);
    $this->assertCount(1, $body['result']['content']);
    $this->assertSame('text', $body['result']['content'][0]['type']);
    $this->assertSame(
      $expected_result,
      Json::decode($body['result']['content'][0]['text']),
    );
  }

  /**
   * Exercises prompt argument completion through MCP JSON-RPC.
   */
  private function assertPromptArgumentCompletion(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('completion/complete', [
      'ref' => [
        'type' => 'ref/prompt',
        'name' => 'test_with_args',
      ],
      'argument' => [
        'name' => 'skill_level',
        'value' => 'b',
      ],
    ], 300, $session_id);

    $this->assertSame(['beginner'], $body['result']['completion']['values']);
    $this->assertSame(1, $body['result']['completion']['total']);
    $this->assertFalse($body['result']['completion']['hasMore']);
  }

  /**
   * Exercises resource template URI-variable completion through JSON-RPC.
   *
   * The resource and prompt fixtures use the same completion plugin ID with
   * different configuration, proving discovery is shared by both reference
   * types.
   *
   * Lists the registered resource templates, selects the fixture template's URI
   * from the wire response, then issues a `ref/resource` completion request for
   * that exact URI and its named variable. Proves Drupal discovery, factory
   * registration, and SDK protocol dispatch line up for resource completion.
   */
  private function assertResourceArgumentCompletion(): void {
    $session_id = $this->initializeMcpSession();

    $templates = $this->callMcp(
      'resources/templates/list',
      [],
      400,
      $session_id,
    );
    $uri_template = NULL;
    foreach ($templates['result']['resourceTemplates'] as $template) {
      if ($template['name'] === 'Fruit') {
        $this->assertSame(['test/custom' => 'template descriptor'], $template['_meta']);
        $uri_template = $template['uriTemplate'];
        break;
      }
    }
    $this->assertSame('test://fruit/{fruit}', $uri_template);

    $body = $this->callMcp('completion/complete', [
      'ref' => [
        'type' => 'ref/resource',
        'uri' => $uri_template,
      ],
      'argument' => [
        'name' => 'fruit',
        'value' => 'bl',
      ],
    ], 401, $session_id);

    $this->assertSame(
      ['blackberry', 'blueberry'],
      $body['result']['completion']['values'],
    );
    $this->assertSame(2, $body['result']['completion']['total']);
    $this->assertFalse($body['result']['completion']['hasMore']);
    $resource = $this->callMcp('resources/read', [
      'uri' => 'test://fruit/blackberry',
    ], 402, $session_id);
    $this->assertSame(['test/custom' => 'template content'], $resource['result']['contents'][0]['_meta']);
  }

  /**
   * An answer to an elicitation resumes the waiting tool without delay.
   *
   * The tool's stream polls the session for the answer, which the client
   * sends as a second POST on the same session. If the stream held the
   * session lock until it ended, that POST would wait out the 30-second
   * lock lease.
   */
  private function assertElicitationAnswerResumesToolPromptly(): void {
    $session_id = $this->initializeMcpSession('2025-06-18', [
      'elicitation' => new \stdClass(),
    ]);
    $headers = [
      'Content-Type' => 'application/json',
      'Accept' => 'application/json, text/event-stream',
      'Mcp-Session-Id' => $session_id,
      'Mcp-Protocol-Version' => '2025-06-18',
    ];

    $call = $this->drupalPost('/mcp', Json::encode([
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => ['name' => 'test_eliciting', 'arguments' => new \stdClass()],
      'id' => 500,
    ]), $headers, TRUE);
    $this->assertSame(200, $call->getStatusCode());
    $this->assertStringStartsWith('text/event-stream', $call->getHeaderLine('Content-Type'));
    $stream = $call->getBody();

    $elicitation = $this->readSseMessage($stream);
    $this->assertSame('elicitation/create', $elicitation['method'] ?? NULL, Json::encode($elicitation));

    $answered_at = microtime(TRUE);
    $answer = $this->drupalPost('/mcp', Json::encode([
      'jsonrpc' => '2.0',
      'id' => $elicitation['id'],
      'result' => ['action' => 'accept', 'content' => ['color' => 'teal']],
    ]), $headers);
    $this->assertSame(202, $answer->getStatusCode());

    $body = $this->readSseMessage($stream);
    $this->assertLessThan(10, microtime(TRUE) - $answered_at);
    $this->assertSame(500, $body['id']);
    $this->assertArrayNotHasKey('error', $body);
    $this->assertSame(
      ['color' => 'teal'],
      Json::decode($body['result']['content'][0]['text'])['data'],
    );
  }

  /**
   * A tool that elicits twice gets both answers on protocol 2026-07-28.
   *
   * Each question ends the request, and the client sends the call again with
   * the answer. The client only echoes the latest answer, so the first one
   * reaches the last round in the signed requestState.
   */
  private function assertMultiRoundElicitationCarriesEarlierAnswers(): void {
    // mcp/sdk 0.7 does not serve the 2026-07-28 era.
    // @phpstan-ignore function.alreadyNarrowedType (false on mcp/sdk 0.7)
    if (!method_exists(StreamableHttpTransport::class, 'handshakeMiddleware')) {
      return;
    }

    $first = $this->callModernTool('test_eliciting_twice', []);
    $this->assertSame('input_required', $first['result']['resultType'] ?? NULL, Json::encode($first));
    $this->assertSame(['color'], array_keys($first['result']['inputRequests']));

    $second = $this->callModernTool('test_eliciting_twice', [
      'inputResponses' => [
        'color' => ['action' => 'accept', 'content' => ['color' => 'teal']],
      ],
    ]);
    $this->assertSame(['size'], array_keys($second['result']['inputRequests'] ?? []), Json::encode($second));
    $this->assertIsString($second['result']['requestState']);

    $last = $this->callModernTool('test_eliciting_twice', [
      'inputResponses' => [
        'size' => ['action' => 'accept', 'content' => ['size' => 'large']],
      ],
      'requestState' => $second['result']['requestState'],
    ]);
    $this->assertFalse($last['result']['isError'] ?? TRUE, Json::encode($last));
    $this->assertSame(
      ['color' => 'teal', 'size' => 'large'],
      Json::decode($last['result']['content'][0]['text'])['data'],
    );
  }

  /**
   * Sends a protocol 2026-07-28 tools/call, which carries no session.
   *
   * @param string $name
   *   The tool name.
   * @param array $round
   *   The multi round-trip params: inputResponses and requestState.
   */
  private function callModernTool(string $name, array $round): array {
    $version = '2026-07-28';
    $response = $this->drupalPost('/mcp', Json::encode([
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => $name,
        'arguments' => new \stdClass(),
        '_meta' => [
          'io.modelcontextprotocol/protocolVersion' => $version,
          'io.modelcontextprotocol/clientCapabilities' => [
            'elicitation' => new \stdClass(),
          ],
        ],
      ] + $round,
      'id' => 600,
    ]), [
      'Content-Type' => 'application/json',
      'Accept' => 'application/json, text/event-stream',
      'MCP-Protocol-Version' => $version,
      'Mcp-Method' => 'tools/call',
      'Mcp-Name' => $name,
    ]);

    $body = $response->getBody()->getContents();
    $this->assertSame(200, $response->getStatusCode(), $body);
    return Json::decode($body);
  }

  /**
   * Reads the next server-sent event from a stream and decodes its data.
   */
  private function readSseMessage(StreamInterface $stream): array {
    while (!$stream->eof()) {
      $line = Utils::readLine($stream);
      if (str_starts_with($line, 'data: ')) {
        return Json::decode(substr($line, 6));
      }
    }
    $this->fail('The event stream ended before the next message.');
  }

  /**
   * Sends a JSON-RPC request to /mcp and decodes the response body.
   */
  private function callMcp(string $method, array $params, int $id, string $session_id): array {
    $request = [
      'jsonrpc' => '2.0',
      'method' => $method,
      'params' => $params,
      'id' => $id,
    ];

    $response = $this->drupalPost(
      '/mcp',
      Json::encode($request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ],
    );

    $this->assertEquals(200, $response->getStatusCode());
    return Json::decode($response->getBody()->getContents());
  }

  /**
   * Sends a JSON-RPC request to /mcp and returns the raw response body.
   */
  private function callMcpRaw(string $method, array $params, int $id, string $session_id): string {
    $request = [
      'jsonrpc' => '2.0',
      'method' => $method,
      'params' => $params,
      'id' => $id,
    ];

    $response = $this->drupalPost(
      '/mcp',
      Json::encode($request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ],
    );

    $this->assertEquals(200, $response->getStatusCode());
    return $response->getBody()->getContents();
  }

  /**
   * Initializes an MCP session and returns the assigned session ID.
   */
  private function initializeMcpSession(string $protocol_version = '2024-11-05', array $capabilities = []): string {
    $init_request = [
      'jsonrpc' => '2.0',
      'method' => 'initialize',
      'params' => [
        'protocolVersion' => $protocol_version,
        'capabilities' => $capabilities,
        'clientInfo' => ['name' => 'Test Client', 'version' => '1.0.0'],
      ],
      'id' => 0,
    ];

    $response = $this->drupalPost(
      '/mcp',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );

    $this->assertEquals(200, $response->getStatusCode());
    $this->assertTrue($response->hasHeader('Mcp-Session-Id'));
    $body = Json::decode($response->getBody()->getContents());
    $this->assertSame([
      McpApps::EXTENSION_ID => ['mimeTypes' => [McpApps::MIME_TYPE]],
    ], $body['result']['capabilities']['extensions']);
    return $response->getHeaderLine('Mcp-Session-Id');
  }

  /**
   * Helper to make POST request to MCP endpoint.
   *
   * With $stream, returns once the headers arrive so an event stream can be
   * read while it is still open.
   */
  private function drupalPost(string $path, string $body, array $headers = [], bool $stream = FALSE) {
    $headers['User-Agent'] = drupal_generate_test_ua($this->databasePrefix);

    // The HTML debug output reads the whole body, which on an open event
    // stream blocks until the stream ends.
    $html_output_enabled = $this->htmlOutputEnabled;
    $this->htmlOutputEnabled = $html_output_enabled && !$stream;
    try {
      $response = $this->getHttpClient()->request('POST', $this->buildUrl($path), [
        'body' => $body,
        'headers' => $headers,
        'http_errors' => FALSE,
        'stream' => $stream,
        'read_timeout' => 60,
      ]);
    }
    finally {
      $this->htmlOutputEnabled = $html_output_enabled;
    }
    $stream = $response->getBody();
    if ($stream->isSeekable()) {
      $stream->rewind();
    }
    return $response;
  }

}
