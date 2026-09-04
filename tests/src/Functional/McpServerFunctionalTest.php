<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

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
      'access default mcp server',
    ]);

    // Servers expose exactly the tools added to them; attach the fixture
    // tools to the shipped default server.
    $default_server = \Drupal::entityTypeManager()
      ->getStorage('mcp_server')
      ->load('default');
    $default_server
      ->addTool('test_echo')
      ->addTool('test_no_input')
      ->save();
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
    $this->assertPromptArgumentCompletion();
    $this->assertResourceArgumentCompletion();
    $this->assertPerServerEndpoints();
  }

  /**
   * Non-default servers answer at their own path with their own identity.
   *
   * Also proves unknown and disabled paths 404 and that sessions do not
   * cross server boundaries.
   */
  private function assertPerServerEndpoints(): void {
    $storage = \Drupal::entityTypeManager()->getStorage('mcp_server');
    $second = $storage->create([
      'id' => 'second',
      'label' => 'Second Server',
      'path' => 'second',
      'server_version' => '2.0.0',
      'pagination_limit' => 50,
      'status' => TRUE,
    ]);
    $second->save();

    // A session initialized against the default server is unknown on the
    // second server: session stores are namespaced per entity.
    $default_session = $this->initializeMcpSession();

    $init_request = [
      'jsonrpc' => '2.0',
      'method' => 'initialize',
      'params' => [
        'protocolVersion' => '2024-11-05',
        'capabilities' => [],
        'clientInfo' => ['name' => 'Test Client', 'version' => '1.0.0'],
      ],
      'id' => 500,
    ];

    // Endpoint access is per server: the anonymous role holds only the
    // default server's permission, so the second endpoint denies it.
    $response = $this->drupalPost(
      '/mcp/second',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );
    $this->assertEquals(401, $response->getStatusCode());

    user_role_grant_permissions('anonymous', ['access second mcp server']);

    // The second endpoint answers with its own serverInfo.
    $response = $this->drupalPost(
      '/mcp/second',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );
    $this->assertEquals(200, $response->getStatusCode());
    $this->assertTrue($response->hasHeader('Mcp-Session-Id'));
    $second_session = $response->getHeaderLine('Mcp-Session-Id');
    $body = Json::decode($response->getBody()->getContents());
    $this->assertSame('Second Server', $body['result']['serverInfo']['name']);
    $this->assertSame('2.0.0', $body['result']['serverInfo']['version']);

    // Tool exposure is per server: the default server has fixture tools,
    // the second server has none because none were added to it.
    $response = $this->drupalPost(
      '/mcp/second',
      Json::encode([
        'jsonrpc' => '2.0',
        'method' => 'tools/list',
        'params' => [],
        'id' => 502,
      ]),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $second_session,
      ],
    );
    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());
    $this->assertSame([], $body['result']['tools']);

    // Cross-server session reuse is rejected.
    $response = $this->drupalPost(
      '/mcp/second',
      Json::encode([
        'jsonrpc' => '2.0',
        'method' => 'tools/list',
        'params' => [],
        'id' => 501,
      ]),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $default_session,
      ],
    );
    $this->assertEquals(404, $response->getStatusCode());

    // Unknown sub-paths 404.
    $response = $this->drupalPost(
      '/mcp/unknown',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );
    $this->assertEquals(404, $response->getStatusCode());

    // The default server's own path is dormant while it holds the default
    // role: it answers at /mcp only.
    $response = $this->drupalPost(
      '/mcp/default',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );
    $this->assertEquals(404, $response->getStatusCode());

    // Disabled servers 404 at their path.
    $second->setStatus(FALSE)->save();
    $response = $this->drupalPost(
      '/mcp/second',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );
    $this->assertEquals(404, $response->getStatusCode());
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
  private function initializeMcpSession(): string {
    $init_request = [
      'jsonrpc' => '2.0',
      'method' => 'initialize',
      'params' => [
        'protocolVersion' => '2024-11-05',
        'capabilities' => [],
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
    return $response->getHeaderLine('Mcp-Session-Id');
  }

  /**
   * Helper to make POST request to MCP endpoint.
   */
  private function drupalPost(string $path, string $body, array $headers = []) {
    $headers['User-Agent'] = drupal_generate_test_ua($this->databasePrefix);

    $response = $this->getHttpClient()->request('POST', $this->buildUrl($path), [
      'body' => $body,
      'headers' => $headers,
      'http_errors' => FALSE,
    ]);
    $stream = $response->getBody();
    if ($stream->isSeekable()) {
      $stream->rewind();
    }
    return $response;
  }

}
