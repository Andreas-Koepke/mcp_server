<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_examples\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Functional tests for MCP Server Examples submodule.
 *
 * @group mcp_server_examples
 */
#[Group('mcp_server_examples')]
#[RunTestsInSeparateProcesses]
final class McpServerExamplesFunctionalTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_examples',
    'jsonapi',
    'serialization',
    'node',
    'user',
    'system',
    'field',
    'text',
    'filter',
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

    $this->container = \Drupal::getContainer();

    user_role_grant_permissions('anonymous', [
      'access content',
      'access mcp server',
      'access mcp server resources',
      'access mcp server prompts',
      'access mcp server tools',
    ]);
  }

  /**
   * Exercises end-to-end MCP workflows for example plugins.
   */
  public function testExamplesIntegration(): void {
    $this->assertPluginDiscovery();
    $this->assertPromptsAvailable();
    $this->assertToolsAvailable();
    $this->assertContentEntityResourceRoundTrip();
  }

  /**
   * Prompts shipped via config/install are listed.
   */
  private function assertPromptsAvailable(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('prompts/list', [], 300, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('prompts', $body['result']);
    $this->assertNotEmpty($body['result']['prompts']);
  }

  /**
   * Example tool plugins are listed.
   */
  private function assertToolsAvailable(): void {
    $session_id = $this->initializeMcpSession();
    $body = $this->callMcp('tools/list', [], 400, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('tools', $body['result']);

    $tool_names = array_column($body['result']['tools'], 'name');
    $this->assertContains('echo:echo', $tool_names);
    $this->assertContains('content_lookup:content_lookup', $tool_names);
  }

  /**
   * Asserts example plugins are discovered.
   */
  private function assertPluginDiscovery(): void {
    // Verify resource template provider plugin manager discovers
    // content_entity.
    $rt_manager = \Drupal::service('plugin.manager.mcp_server.resource_template_provider');
    $rt_definitions = $rt_manager->getDefinitions();
    $this->assertArrayHasKey('content_entity', $rt_definitions);

    // Verify completion provider plugin manager discovers both providers.
    $cp_manager = \Drupal::service('plugin.manager.mcp_server.prompt_argument_completion_provider');
    $cp_definitions = $cp_manager->getDefinitions();
    $this->assertArrayHasKey('entity_query', $cp_definitions);
    $this->assertArrayHasKey('static_list', $cp_definitions);
  }

  /**
   * Asserts reading a content entity as a resource.
   */
  private function assertContentEntityResourceRoundTrip(): void {
    $this->drupalCreateContentType(['type' => 'article', 'name' => 'Article']);

    // JSON:API generates routes per resource type lazily during the install
    // hook; force a rebuild so the article-specific route exists when the
    // serializer requests it during the read.
    \Drupal::service('router.builder')->rebuild();

    $node = $this->drupalCreateNode([
      'type' => 'article',
      'title' => 'Test Node',
      'status' => 1,
    ]);

    $session_id = $this->initializeMcpSession();

    $body = $this->callMcp('resources/read', [
      'uri' => 'drupal://entity/node/' . $node->id(),
    ], 1, $session_id);

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('contents', $body['result']);
    $this->assertNotEmpty($body['result']['contents']);

    $content = $body['result']['contents'][0];
    $this->assertEquals('drupal://entity/node/' . $node->id(), $content['uri']);
    $this->assertEquals('application/vnd.api+json', $content['mimeType']);
    $this->assertArrayHasKey('text', $content);

    $json_api_data = Json::decode($content['text']);
    $this->assertArrayHasKey('data', $json_api_data);
    $this->assertEquals('node--article', $json_api_data['data']['type']);
    $this->assertEquals($node->uuid(), $json_api_data['data']['id']);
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
    $raw = $response->getBody()->getContents();
    // Streaming responses arrive as SSE: parse the first data: line.
    if (str_starts_with($response->getHeaderLine('Content-Type'), 'text/event-stream')) {
      foreach (preg_split('/\r?\n/', $raw) as $line) {
        if (str_starts_with($line, 'data: ')) {
          return Json::decode(substr($line, 6));
        }
      }
    }
    return Json::decode($raw);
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
