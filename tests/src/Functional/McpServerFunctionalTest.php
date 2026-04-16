<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\BrowserTestBase;

/**
 * Functional coverage for the core MCP server runtime.
 *
 * Scope limited to module-owned behavior: session init, prompt listing, and
 * the prompt argument completion provider. Tool bridging is exercised by the
 * `mcp_server_tool_bridge` test suite.
 *
 * @group mcp_server
 */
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
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Test node IDs for entity query provider tests.
   */
  private array $testNodeIds = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->container->get('module_installer')
      ->install(['mcp_server', 'mcp_server_tool_bridge', 'mcp_server_test']);
    $this->container = \Drupal::getContainer();

    user_role_grant_permissions('anonymous', [
      'access content',
      'access mcp server',
      'access mcp server prompts',
    ]);

    $this->createTestContent();
  }

  /**
   * Exercises end-to-end MCP workflows in a single installation.
   */
  public function testEndToEndWorkflows(): void {
    $this->assertPromptWithArgumentsRegistered();
    $this->assertPromptWithoutArgumentsStillWorks();
    $this->assertSamplingToolIsDiscoverable();
    $this->assertEntityQueryCompletionProvider();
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
      if ($prompt['name'] === 'audio_coaching') {
        $found = $prompt;
        break;
      }
    }

    $this->assertNotNull($found);
    $this->assertIsArray($found['arguments']);
    $this->assertEmpty($found['arguments']);
  }

  /**
   * The sampling test tool is discoverable via tools/list.
   */
  private function assertSamplingToolIsDiscoverable(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('tools/list', [], 200, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('tools', $body['result']);

    $sampling_tool = NULL;
    foreach ($body['result']['tools'] as $tool) {
      if ($tool['name'] === 'Sampling Test') {
        $sampling_tool = $tool;
        break;
      }
    }

    $this->assertNotNull($sampling_tool);
    $this->assertArrayHasKey('inputSchema', $sampling_tool);
    $this->assertArrayHasKey('prompt', $sampling_tool['inputSchema']['properties'] ?? []);
  }

  /**
   * Exercises the entity_query prompt argument completion provider.
   */
  private function assertEntityQueryCompletionProvider(): void {
    $this->drupalCreateContentType(['type' => 'article', 'name' => 'Article']);

    $node = $this->drupalCreateNode([
      'type' => 'article',
      'title' => 'Test Article One',
      'status' => 1,
    ]);
    $this->testNodeIds[] = $node->id();

    $provider = \Drupal::service('plugin.manager.prompt_argument_completion_provider')
      ->createInstance('entity_query', [
        'entity_type' => 'node',
        'bundle' => 'article',
      ]);

    $results = $provider->getCompletions('Test Article', [
      'entity_type' => 'node',
      'bundle' => 'article',
    ]);

    $this->assertNotEmpty($results);
    foreach ($results as $url) {
      $this->assertStringContainsString('http', $url);
    }
  }

  /**
   * Sends a JSON-RPC request to /_mcp and decodes the response body.
   */
  private function callMcp(string $method, array $params, int $id, string $session_id): array {
    $request = [
      'jsonrpc' => '2.0',
      'method' => $method,
      'params' => $params,
      'id' => $id,
    ];

    $response = $this->drupalPost(
      '/_mcp',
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
      '/_mcp',
      Json::encode($init_request),
      ['Content-Type' => 'application/json'],
    );

    $this->assertEquals(200, $response->getStatusCode());
    $this->assertTrue($response->hasHeader('Mcp-Session-Id'));
    return $response->getHeaderLine('Mcp-Session-Id');
  }

  /**
   * Creates baseline test content.
   */
  private function createTestContent(): void {
    // No-op placeholder: content is created by individual scenarios on demand.
  }

  /**
   * Helper to make POST request to MCP endpoint.
   */
  private function drupalPost(string $path, string $body, array $headers = []) {
    $session = $this->getSession();
    $session->setCookie('SIMPLETEST_USER_AGENT', drupal_generate_test_ua($this->databasePrefix));

    $client = $this->getHttpClient();
    $options = [
      'body' => $body,
      'headers' => $headers,
      'http_errors' => FALSE,
    ];

    $driver = $session->getDriver();
    if (method_exists($driver, 'getClient')) {
      $client_cookies = $driver->getClient()->getCookieJar()->all();
      if (!empty($client_cookies)) {
        $cookie_strings = [];
        foreach ($client_cookies as $cookie) {
          $cookie_strings[] = $cookie->getName() . '=' . $cookie->getValue();
        }
        $options['headers']['Cookie'] = implode('; ', $cookie_strings);
      }
    }

    $response = $client->request('POST', $this->buildUrl($path), $options);
    $stream = $response->getBody();
    if ($stream->isSeekable()) {
      $stream->rewind();
    }
    return $response;
  }

}
