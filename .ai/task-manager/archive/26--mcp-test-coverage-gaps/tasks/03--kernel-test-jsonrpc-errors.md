---
id: 3
group: "kernel-tests"
dependencies: []
status: "pending"
created: "2025-12-02"
skills:
  - phpunit
  - drupal-backend
---
# Add JSON-RPC Error Codes Kernel Test

## Objective
Create a new kernel test `JsonRpcErrorCodesTest` to verify standard JSON-RPC error codes are returned for protocol violations: `-32600` (Invalid request), `-32601` (Method not found), `-32602` (Invalid params), `-32603` (Internal error).

## Skills Required
- PHPUnit kernel testing for Drupal
- Understanding of JSON-RPC 2.0 specification error codes

## Acceptance Criteria
- [ ] New `JsonRpcErrorCodesTest.php` kernel test created
- [ ] Test verifies `-32600` for invalid JSON-RPC request (missing jsonrpc field)
- [ ] Test verifies `-32601` for unknown method name
- [ ] Test verifies `-32602` for invalid params structure
- [ ] Test verifies `-32603` for internal error (if triggerable)
- [ ] Tests pass: `vendor/bin/phpunit --filter JsonRpcErrorCodesTest`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Create new file: `/var/www/html/web/modules/contrib/mcp_server/tests/src/Kernel/JsonRpcErrorCodesTest.php`
- Test via direct service calls, not HTTP (kernel test)
- Use the MCP SDK's server/handler directly if possible
- Follow existing kernel test patterns (e.g., `OAuthScopeIntegrationTest`)

## Input Dependencies
- MCP SDK server components
- Understanding of how JSON-RPC requests are processed

## Output Artifacts
- New `JsonRpcErrorCodesTest.php` file
- All tests passing

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Test File Structure

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Tests JSON-RPC standard error codes.
 *
 * Verifies that the MCP server returns correct JSON-RPC 2.0 error codes
 * for protocol violations and error conditions.
 *
 * @group mcp_server
 */
final class JsonRpcErrorCodesTest extends KernelTestBase {

  protected static $modules = [
    'system',
    'user',
    'mcp_server',
    'tool',
    'simple_oauth',
    'consumers',
    'file',
    'image',
    'options',
    'serialization',
  ];

  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('oauth2_token');
    $this->installConfig(['simple_oauth', 'tool']);
  }

  /**
   * Tests error code -32600 for invalid JSON-RPC request.
   */
  public function testInvalidRequestError(): void {
    // A request missing the required 'jsonrpc' field should return -32600
    $invalid_request = [
      'method' => 'tools/list',
      'id' => 1,
      // Missing 'jsonrpc' => '2.0'
    ];

    $error = $this->processRequestAndGetError($invalid_request);

    $this->assertEquals(-32600, $error['code'], 'Missing jsonrpc field should return -32600');
    $this->assertStringContainsString('Invalid', $error['message']);
  }

  /**
   * Tests error code -32601 for unknown method.
   */
  public function testMethodNotFoundError(): void {
    $request = [
      'jsonrpc' => '2.0',
      'method' => 'nonexistent/method',
      'id' => 2,
    ];

    $error = $this->processRequestAndGetError($request);

    $this->assertEquals(-32601, $error['code'], 'Unknown method should return -32601');
    $this->assertStringContainsString('not found', strtolower($error['message']));
  }

  /**
   * Tests error code -32602 for invalid params.
   */
  public function testInvalidParamsError(): void {
    // tools/call requires 'name' param
    $request = [
      'jsonrpc' => '2.0',
      'method' => 'tools/call',
      'params' => [
        // Missing required 'name' parameter
        'arguments' => [],
      ],
      'id' => 3,
    ];

    $error = $this->processRequestAndGetError($request);

    $this->assertEquals(-32602, $error['code'], 'Missing required param should return -32602');
    $this->assertStringContainsString('param', strtolower($error['message']));
  }

  /**
   * Processes a JSON-RPC request and extracts the error.
   *
   * @param array $request
   *   The JSON-RPC request array.
   *
   * @return array
   *   The error object from the response.
   */
  private function processRequestAndGetError(array $request): array {
    // Option 1: Use the SDK's JsonRpcHandler directly
    // This depends on how the MCP SDK exposes its request processing

    // Option 2: Create a minimal test that simulates the request processing
    // by instantiating the server components directly

    // The actual implementation will depend on what's exposed by the SDK
    // Look at McpServerController::handle() to see how requests are processed

    // Placeholder - actual implementation needed
    $response = $this->simulateJsonRpcRequest($request);

    $this->assertArrayHasKey('error', $response, 'Response should contain error');
    return $response['error'];
  }

  /**
   * Simulates processing a JSON-RPC request.
   *
   * @param array $request
   *   The request data.
   *
   * @return array
   *   The response data.
   */
  private function simulateJsonRpcRequest(array $request): array {
    // This method needs to invoke the MCP server's request handling
    // The implementation depends on what services are available

    // Look at the SDK and how McpServerController works
    // to determine the best approach for testing

    // May need to:
    // 1. Create a mock transport
    // 2. Initialize the server
    // 3. Process the request
    // 4. Capture the response

    return ['error' => ['code' => -1, 'message' => 'Not implemented']];
  }

}
```

### Alternative Approach - Functional Test

If kernel-level testing of JSON-RPC errors is not feasible due to SDK design, consider adding these as functional test helpers instead:

```php
private function assertJsonRpcErrorCodes(): void {
    $session_id = $this->initializeMcpSession();

    // Test -32601 Method not found
    $response = $this->drupalPost('/_mcp', Json::encode([
        'jsonrpc' => '2.0',
        'method' => 'nonexistent/method',
        'id' => 400,
    ]), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $body = Json::decode($response->getBody()->getContents());
    $this->assertEquals(-32601, $body['error']['code'] ?? NULL);
}
```

### Notes

- The actual error codes returned depend on the MCP SDK implementation
- Some errors may be caught at different layers (SDK vs Drupal)
- If certain error codes cannot be triggered, document this in the test
- `-32603` (Internal error) may be difficult to trigger without mocking

</details>
