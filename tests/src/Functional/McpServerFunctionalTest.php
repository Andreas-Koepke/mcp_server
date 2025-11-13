<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\consumers\Entity\Consumer;
use Drupal\Core\Url;
use Drupal\mcp_server\Entity\McpToolConfig;
use Drupal\simple_oauth\Entity\Oauth2Token;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\simple_oauth\Functional\RequestHelperTrait;
use Drupal\Tests\simple_oauth\Functional\SimpleOauthTestTrait;

/**
 * Consolidated functional tests for MCP Server end-to-end workflows.
 *
 * All scenarios run in a single Drupal installation to avoid expensive
 * site rebuilds. Each scenario is a private helper method.
 *
 * @group mcp_server
 */
final class McpServerFunctionalTest extends BrowserTestBase {

  use SimpleOauthTestTrait;
  use RequestHelperTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'mcp_server_test_tool',
    'tool',
    'simple_oauth',
    'simple_oauth_server_metadata',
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

    // Set up OAuth keys to prevent Simple OAuth errors during initialization.
    // Note: We test with cookie authentication rather than OAuth tokens to
    // avoid test complexity. OAuth authentication is handled by Drupal's
    // standard 'oauth2' authentication provider.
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
   * Tests all end-to-end MCP Server workflows via HTTP.
   *
   * This consolidated test runs all functional scenarios in a single
   * Drupal installation to avoid expensive site rebuilds.
   */
  public function testEndToEndWorkflows(): void {
    // Authentication scenarios.
    $this->assertAnonymousRequestToRequiredToolReturns401();
    $this->assertAuthenticatedRequestToRequiredToolSucceeds();
    $this->assertInvalidTokenReturns401();
    $this->assertAnonymousRequestToOptionalToolSucceeds();

    // OAuth metadata scenarios.
    $this->assertMetadataEndpointWithoutScopes();
    $this->assertMetadataEndpointWithScopes();
    $this->assertMetadataRfc9728Compliance();
  }

  /**
   * Assert anonymous request to required mode tool returns 401.
   */
  private function assertAnonymousRequestToRequiredToolReturns401(): void {
    // Verify tool config was created correctly.
    $config = \Drupal::entityTypeManager()->getStorage('mcp_tool_config')->load('test_required_auth');
    $this->assertNotNull($config, 'Tool config should exist');
    $this->assertEquals('required', $config->getAuthenticationMode(), 'Tool should have required auth mode');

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
    $response_code = $response->getStatusCode();
    $response_content = $response->getBody()->getContents();
    $this->assertEquals(401, $response_code, 'Anonymous user should get 401 for required auth tool');

    // Assert WWW-Authenticate header is present.
    $this->assertTrue($response->hasHeader('WWW-Authenticate'), 'WWW-Authenticate header should be present for 401 response');
    $this->assertStringContainsString('Bearer', $response->getHeaderLine('WWW-Authenticate'), 'WWW-Authenticate should specify Bearer token type');

    // Parse and validate JSON-RPC error response.
    // Use the already-read content since PSR-7 streams are consumed.
    $body = Json::decode($response_content);

    // Assert JSON-RPC error format.
    $this->assertEquals('2.0', $body['jsonrpc'], 'Response should be valid JSON-RPC 2.0');
    $this->assertEquals(1, $body['id'], 'Response ID should match request ID');
    $this->assertArrayHasKey('error', $body, 'Response should contain error object');

    // Assert error code is -32001 (Authentication required).
    $this->assertEquals(-32001, $body['error']['code'], 'Error code should be -32001 for authentication required');
    $this->assertEquals('Authentication required', $body['error']['message'], 'Error message should indicate authentication is required');

    // Assert error data includes tool name and authentication mode.
    $this->assertArrayHasKey('data', $body['error'], 'Error should include data object');
    $this->assertEquals('test_required_tool', $body['error']['data']['tool'], 'Error data should identify the tool');
    $this->assertEquals('required', $body['error']['data']['authentication_mode'], 'Error data should indicate authentication mode is required');
  }

  /**
   * Assert authenticated request to required mode tool succeeds.
   */
  private function assertAuthenticatedRequestToRequiredToolSucceeds(): void {
    // Log in with cookie authentication.
    // Note: We use cookie auth instead of OAuth Bearer tokens to avoid
    // test complexity with JWT token generation. OAuth authentication
    // is handled by Drupal's standard 'oauth2' authentication provider.
    $this->drupalLogin($this->testUser);

    // Initialize MCP session without authentication.
    // MCP protocol allows initialize without auth; authentication is
    // checked per-tool during tool execution.
    $session_id = $this->initializeMcpSession();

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

    // Make authenticated request using cookie session.
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ]
    );

    // Assert 200 OK status (tool execution succeeded).
    $this->assertEquals(200, $response->getStatusCode(), 'Authenticated request to required auth tool should succeed');

    // Parse response body.
    $body = Json::decode($response->getBody()->getContents());

    // Should be a valid JSON-RPC response (not an error).
    $this->assertEquals('2.0', $body['jsonrpc'], 'Response should be valid JSON-RPC 2.0');
    $this->assertEquals(2, $body['id'], 'Response ID should match request ID');
    $this->assertArrayNotHasKey('error', $body, 'Response should not contain error when authenticated');
    $this->assertArrayHasKey('result', $body, 'Response should contain result when tool execution succeeds');
  }

  /**
   * Assert logged-out user to required mode tool returns 401.
   *
   * This tests that after logging out, the user is anonymous and cannot
   * access tools that require authentication.
   */
  private function assertInvalidTokenReturns401(): void {
    // Log out to become anonymous.
    $this->drupalLogout();

    // Initialize MCP session as anonymous.
    $session_id = $this->initializeMcpSession();

    // Build JSON-RPC request.
    $jsonrpc_request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        'name' => 'test_required_tool',
        'arguments' => ['message' => 'anonymous test after logout'],
      ],
      'id' => 3,
    ];

    // Make request as anonymous user.
    $response = $this->drupalPost(
      '/_mcp',
      Json::encode($jsonrpc_request),
      [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
      ]
    );

    // Assert 401 status (anonymous user cannot access required auth tool).
    $this->assertEquals(401, $response->getStatusCode(), 'Anonymous user should receive 401 Unauthorized');

    // Parse response body.
    $body = Json::decode($response->getBody()->getContents());

    // Assert JSON-RPC error response.
    $this->assertArrayHasKey('error', $body, 'Response should contain error for anonymous user');
    $this->assertEquals(-32001, $body['error']['code'], 'Error code should be -32001 for authentication required');
    $this->assertEquals('Authentication required', $body['error']['message'], 'Error message should indicate authentication is required');
  }

  /**
   * Assert anonymous request to optional mode tool succeeds.
   */
  private function assertAnonymousRequestToOptionalToolSucceeds(): void {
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
    $this->assertEquals(200, $response->getStatusCode(), 'Anonymous request to optional auth tool should succeed');

    // Parse response body.
    $body = Json::decode($response->getBody()->getContents());

    // Should be a valid JSON-RPC response (not an error).
    $this->assertEquals('2.0', $body['jsonrpc'], 'Response should be valid JSON-RPC 2.0');
    $this->assertEquals(4, $body['id'], 'Response ID should match request ID');
    $this->assertArrayNotHasKey('error', $body, 'Response should not contain error for optional auth tool');
    $this->assertArrayHasKey('result', $body, 'Response should contain result when tool execution succeeds');
  }

  /**
   * Assert metadata endpoint works without scopes.
   */
  private function assertMetadataEndpointWithoutScopes(): void {
    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    $this->assertIsArray($metadata, 'Metadata endpoint should return JSON array');
    $this->assertArrayHasKey('resource', $metadata, 'Metadata should contain resource field');

    // No scopes should be present.
    if (isset($metadata['scopes_supported'])) {
      $this->assertEmpty($metadata['scopes_supported'], 'No scopes should be present when no tools with scopes configured');
    }
  }

  /**
   * Assert metadata endpoint includes MCP scopes.
   */
  private function assertMetadataEndpointWithScopes(): void {
    // Create tool configs with scopes.
    McpToolConfig::create([
      'id' => 'metadata_tool1',
      'tool_id' => 'metadata_tool1',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['content:read', 'content:write'],
    ])->save();

    McpToolConfig::create([
      'id' => 'metadata_tool2',
      'tool_id' => 'metadata_tool2',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['widget:delete'],
    ])->save();

    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    $this->assertArrayHasKey('scopes_supported', $metadata, 'Metadata should include scopes_supported when tools have scopes');

    $scopes = $metadata['scopes_supported'];
    $this->assertContains('content:read', $scopes, 'Scopes should include content:read');
    $this->assertContains('content:write', $scopes, 'Scopes should include content:write');
    $this->assertContains('widget:delete', $scopes, 'Scopes should include widget:delete');
  }

  /**
   * Assert metadata endpoint complies with RFC 9728.
   */
  private function assertMetadataRfc9728Compliance(): void {
    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    // Required fields per RFC 9728.
    $this->assertArrayHasKey('resource', $metadata, 'RFC 9728 requires resource field');

    // Optional but expected fields.
    if (isset($metadata['scopes_supported'])) {
      $this->assertIsArray($metadata['scopes_supported'], 'scopes_supported must be an array if present');
      foreach ($metadata['scopes_supported'] as $scope) {
        $this->assertIsString($scope, 'Each scope must be a string');
      }
    }
  }

  /**
   * Initialize an MCP session.
   *
   * @param array $headers
   *   Additional HTTP headers.
   *
   * @return string
   *   The session ID.
   */
  private function initializeMcpSession(array $headers = []): string {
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
    $this->assertTrue($response->hasHeader('Mcp-Session-Id'), 'Session ID should be in response');
    return $response->getHeaderLine('Mcp-Session-Id');
  }

  /**
   * Create tool configurations for different authentication modes.
   */
  private function createToolConfigs(): void {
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
  private function createAccessToken(): string {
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
   * Helper to make POST request to MCP endpoint.
   *
   * @param string $path
   *   The request path.
   * @param string $body
   *   The request body (JSON).
   * @param array $headers
   *   HTTP headers.
   *
   * @return \Psr\Http\Message\ResponseInterface
   *   The Guzzle response object.
   */
  private function drupalPost(string $path, string $body, array $headers = []) {
    // Set test cookie required for Drupal functional tests to work properly.
    $session = $this->getSession();
    $session->setCookie('SIMPLETEST_USER_AGENT', drupal_generate_test_ua($this->databasePrefix));

    $client = $this->getHttpClient();

    $options = [
      'body' => $body,
      'headers' => $headers,
      'http_errors' => FALSE,
    ];

    // Include session cookies for authenticated requests.
    // This allows cookie-based authentication to work with Guzzle requests.
    $driver = $session->getDriver();
    if (method_exists($driver, 'getClient')) {
      // BrowserKitDriver provides access to the Symfony BrowserKit client.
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

    // Rewind the response body stream so it can be read multiple times.
    // PSR-7 streams are consumed after reading, and Drupal's test framework
    // may read them for browser output generation.
    $stream = $response->getBody();
    if ($stream->isSeekable()) {
      $stream->rewind();
    }

    return $response;
  }

}
