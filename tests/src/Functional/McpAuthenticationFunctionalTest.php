<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\consumers\Entity\Consumer;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\simple_oauth\Entity\Oauth2Token;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\simple_oauth\Functional\SimpleOauthTestTrait;

/**
 * Tests authentication flows via HTTP requests.
 *
 * @group mcp_server
 */
final class McpAuthenticationFunctionalTest extends BrowserTestBase {

  use SimpleOauthTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_test_tool',
    'tool',
    'simple_oauth',
    'consumers',
    'serialization',
    'user',
    'system',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The OAuth client.
   *
   * @var \Drupal\consumers\Entity\Consumer
   */
  protected Consumer $client;

  /**
   * A test user with permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $testUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Set up OAuth keys.
    $this->setUpKeys();

    // Grant anonymous users access to content (required for MCP endpoint).
    user_role_grant_permissions('anonymous', ['access content']);

    // Create a test user with permissions to access content.
    $this->testUser = $this->drupalCreateUser(['access content']);

    // Create OAuth consumer (client).
    $this->client = Consumer::create([
      'label' => 'Test OAuth Client',
      'client_id' => 'test_client_id',
      'secret' => 'test_client_secret',
      'confidential' => TRUE,
      'user_id' => $this->testUser->id(),
    ]);
    $this->client->save();

    // Create tool configs for testing different authentication modes.
    $this->createToolConfigs();
  }

  /**
   * Initialize an MCP session.
   *
   * @return string
   *   The session ID.
   */
  protected function initializeMcpSession(array $headers = []): string {
    $init_request = [
      'jsonrpc' => '2.0',
      'method' => 'initialize',
      'params' => [
        'protocolVersion' => '2024-11-05',
        'capabilities' => [],
        'clientInfo' => [
          'name' => 'Test Client',
          'version' => '1.0.0',
        ],
      ],
      'id' => 0,
    ];

    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($init_request),
      array_merge(['Content-Type' => 'application/json'], $headers)
    );

    $this->assertEquals(200, $response->getStatusCode(), 'Initialize request should succeed');

    // Extract session ID from response header.
    $this->assertTrue($response->headers->has('Mcp-Session-Id'), 'Session ID should be in response');
    return $response->headers->get('Mcp-Session-Id');
  }

  /**
   * Create tool configurations for different authentication modes.
   */
  protected function createToolConfigs(): void {
    // Tool with required authentication.
    $required_tool = McpToolConfig::create([
      'id' => 'test_required_auth',
      'label' => 'Test Required Auth',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'test_required_tool',
      'status' => TRUE,
    ]);
    $required_tool->setAuthenticationMode('required');
    $required_tool->save();

    // Tool with optional authentication.
    $optional_tool = McpToolConfig::create([
      'id' => 'test_optional_auth',
      'label' => 'Test Optional Auth',
      'tool_id' => 'mcp_server_test:example',
      'mcp_name' => 'test_optional_tool',
      'status' => TRUE,
    ]);
    $optional_tool->setAuthenticationMode('optional');
    $optional_tool->save();
  }

  /**
   * Create a valid OAuth access token for the test user.
   *
   * @return string
   *   The access token value.
   */
  protected function createAccessToken(): string {
    // Create an access token entity.
    $token = Oauth2Token::create([
      'bundle' => 'access_token',
      'auth_user_id' => $this->testUser->id(),
      'client' => $this->client->id(),
      'value' => $this->randomMachineName(128),
      'expire' => time() + 3600,
      'status' => TRUE,
    ]);
    $token->save();

    return $token->get('value')->value;
  }

  /**
   * Test anonymous request to required mode tool returns 401.
   */
  public function testAnonymousRequestToRequiredModeTool(): void {
    // First initialize MCP session.
    $session_id = $this->initializeMcpSession();

    // Build JSON-RPC request for the required auth tool.
    $jsonrpc_request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => 'test_required_tool',
        'arguments' => ['message' => 'test'],
      ],
      'id' => 1,
    ];

    // Make request without Authorization header (anonymous).
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ]
    );

    // Assert 401 Unauthorized status.
    $this->assertEquals(401, $response->getStatusCode(), 'Anonymous user should get 401 for required auth tool. Response: ' . $response->getContent());

    // Assert WWW-Authenticate header is present.
    $this->assertTrue($response->headers->has('WWW-Authenticate'));
    $this->assertStringContainsString('Bearer', $response->headers->get('WWW-Authenticate'));

    // Parse and validate JSON-RPC error response.
    $body = Json::decode($response->getContent());

    // Assert JSON-RPC error format.
    $this->assertEquals('2.0', $body['jsonrpc']);
    $this->assertEquals(1, $body['id']);
    $this->assertArrayHasKey('error', $body);

    // Assert error code is -32001 (Authentication required).
    $this->assertEquals(-32001, $body['error']['code']);
    $this->assertEquals('Authentication required', $body['error']['message']);

    // Assert error data includes tool name and authentication mode.
    $this->assertArrayHasKey('data', $body['error']);
    $this->assertEquals('test_required_tool', $body['error']['data']['tool']);
    $this->assertEquals('required', $body['error']['data']['authentication_mode']);
  }

  /**
   * Test authenticated request to required mode tool succeeds.
   */
  public function testAuthenticatedRequestToRequiredModeTool(): void {
    // Create a valid access token.
    $token = $this->createAccessToken();

    // Initialize MCP session with authentication.
    $session_id = $this->initializeMcpSession([
      'Authorization' => 'Bearer ' . $token,
    ]);

    // Build JSON-RPC request.
    $jsonrpc_request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => 'test_required_tool',
        'arguments' => ['message' => 'authenticated test'],
      ],
      'id' => 2,
    ];

    // Make request with Bearer token.
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
        'Authorization' => 'Bearer ' . $token,
      ]
    );

    // Assert 200 OK status (tool execution succeeded).
    $this->assertEquals(200, $response->getStatusCode());

    // Parse response body.
    $body = Json::decode($response->getContent());

    // Should be a valid JSON-RPC response (not an error).
    $this->assertEquals('2.0', $body['jsonrpc']);
    $this->assertEquals(2, $body['id']);
    $this->assertArrayNotHasKey('error', $body);
    $this->assertArrayHasKey('result', $body);
  }

  /**
   * Test invalid token to required mode tool returns 401.
   */
  public function testInvalidTokenToRequiredModeTool(): void {
    // Use an invalid/fake token.
    $invalid_token = 'invalid_token_' . $this->randomMachineName(32);

    // Initialize MCP session with invalid token.
    $session_id = $this->initializeMcpSession([
      'Authorization' => 'Bearer ' . $invalid_token,
    ]);

    // Build JSON-RPC request.
    $jsonrpc_request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => 'test_required_tool',
        'arguments' => ['message' => 'invalid token test'],
      ],
      'id' => 3,
    ];

    // Make request with invalid Bearer token.
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
        'Authorization' => 'Bearer ' . $invalid_token,
      ]
    );

    // Assert 401 status (user remains anonymous with invalid token).
    $this->assertEquals(401, $response->getStatusCode());

    // Parse response body.
    $body = Json::decode($response->getContent());

    // Assert JSON-RPC error response.
    $this->assertArrayHasKey('error', $body);
    $this->assertEquals(-32001, $body['error']['code']);
    $this->assertEquals('Authentication required', $body['error']['message']);
  }

  /**
   * Test anonymous request to optional mode tool succeeds.
   */
  public function testAnonymousRequestToOptionalModeTool(): void {
    // Initialize MCP session without authentication.
    $session_id = $this->initializeMcpSession();

    // Build JSON-RPC request for optional auth tool.
    $jsonrpc_request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => 'test_optional_tool',
        'arguments' => ['message' => 'optional test'],
      ],
      'id' => 4,
    ];

    // Make request without Authorization header.
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ]
    );

    // Assert 200 OK status (tool execution allowed for anonymous).
    $this->assertEquals(200, $response->getStatusCode());

    // Parse response body.
    $body = Json::decode($response->getContent());

    // Should be a valid JSON-RPC response (not an error).
    $this->assertEquals('2.0', $body['jsonrpc']);
    $this->assertEquals(4, $body['id']);
    $this->assertArrayNotHasKey('error', $body);
    $this->assertArrayHasKey('result', $body);
  }

  /**
   * Helper to make POST request to MCP endpoint.
   *
   * @param string $path
   *   The request path.
   * @param string $body
   *   The request body (JSON).
   * @param array $headers
   *   HTTP headers.
   *
   * @return object
   *   Wrapper object with getStatusCode(), getContent(), and headers property.
   */
  protected function drupalPost(string $path, string $body, array $headers = []) {
    $client = $this->getHttpClient();

    $options = [
      'body' => $body,
      'headers' => $headers,
      'http_errors' => FALSE,
    ];

    $response = $client->request('POST', $this->buildUrl($path), $options);

    // Wrap Guzzle response to match expected interface.
    return new class($response) {
      private $response;
      public $headers;

      public function __construct($response) {
        $this->response = $response;
        $this->headers = new class($response) {
          private $response;

          public function __construct($response) {
            $this->response = $response;
          }

          /**
           *
           */
          public function has($name): bool {
            return $this->response->hasHeader($name);
          }

          /**
           *
           */
          public function get($name): ?string {
            return $this->response->getHeaderLine($name);
          }

        };
      }

      /**
       *
       */
      public function getStatusCode(): int {
        return $this->response->getStatusCode();
      }

      /**
       *
       */
      public function getContent(): string {
        return $this->response->getBody()->getContents();
      }

    };
  }

}
