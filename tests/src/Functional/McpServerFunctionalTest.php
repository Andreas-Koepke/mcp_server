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
 * Scope limited to module-owned behavior: session init, prompt listing, and
 * the prompt argument completion provider. Tool bridging is exercised by the
 * `mcp_server_tool_bridge` test suite. Exercises real example plugins from
 * `mcp_server_examples` rather than test-only fixtures.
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
      ->install(['mcp_server', 'mcp_server_examples']);
    $this->container = \Drupal::getContainer();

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
    $this->assertExampleToolIsDiscoverable();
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
   * The echo example tool is discoverable via tools/list.
   */
  private function assertExampleToolIsDiscoverable(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('tools/list', [], 200, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('tools', $body['result']);

    $echo_tool = NULL;
    foreach ($body['result']['tools'] as $tool) {
      if ($tool['name'] === 'echo:echo') {
        $echo_tool = $tool;
        break;
      }
    }

    $this->assertNotNull($echo_tool, 'Echo tool should be discoverable');
    $this->assertArrayHasKey('inputSchema', $echo_tool);
    $this->assertArrayHasKey('message', $echo_tool['inputSchema']['properties'] ?? []);
  }

  /**
   * Exercises a test prompt argument completion provider.
   */
  private function assertEntityQueryCompletionProvider(): void {
    $this->drupalCreateContentType(['type' => 'article', 'name' => 'Article']);

    $this->drupalCreateNode([
      'type' => 'article',
      'title' => 'Test Article One',
      'status' => 1,
    ]);

    $provider = \Drupal::service('plugin.manager.mcp_server.prompt_argument_completion_provider')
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
