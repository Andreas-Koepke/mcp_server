---
id: 1
group: "functional-tests"
dependencies: []
status: "pending"
created: "2025-12-02"
skills:
  - phpunit
  - drupal-backend
---
# Add MCP Protocol Coverage to Functional Tests

## Objective
Extend `McpServerFunctionalTest` with helper methods testing `prompts/get` with argument interpolation, `resources/read` via HTTP, HTTP GET method rejection, and resource template completions.

## Skills Required
- PHPUnit functional testing for Drupal
- Understanding of MCP protocol JSON-RPC methods

## Acceptance Criteria
- [ ] `assertPromptGetWithInterpolation()` helper tests `prompts/get` and verifies `{{argument_name}}` interpolation
- [ ] `assertResourceReadViaHttp()` helper tests `resources/read` endpoint returns JSON:API content
- [ ] `assertHttpGetReturns405()` helper verifies GET `/_mcp` returns 405 Method Not Allowed
- [ ] `assertResourceTemplateCompletions()` helper tests `completion/complete` with `ref/resource` type
- [ ] All helpers called from consolidated test method in `testEndToEndWorkflows()`
- [ ] Tests pass: `vendor/bin/phpunit --filter McpServerFunctionalTest`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Add methods to existing `/var/www/html/web/modules/contrib/mcp_server/tests/src/Functional/McpServerFunctionalTest.php`
- Use existing fixtures from `mcp_server_test` module:
  - `test_with_args` - has `{{skill_level}}` and `{{surface}}` placeholders
- Enable `content_entity` resource plugin for resource tests
- Follow existing patterns: `initializeMcpSession()`, `drupalPost()` helper

## Input Dependencies
- Existing `McpServerFunctionalTest` class with helper methods
- Existing test fixtures in `mcp_server_test` module

## Output Artifacts
- Updated `McpServerFunctionalTest.php` with 4 new helper methods
- All tests passing

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### 1. assertPromptGetWithInterpolation()

```php
private function assertPromptGetWithInterpolation(): void {
    $session_id = $this->initializeMcpSession();

    // Use test_with_args fixture which has {{skill_level}} and {{surface}}
    $jsonrpc_request = [
        'jsonrpc' => '2.0',
        'method' => 'prompts/get',
        'params' => [
            'name' => 'test_with_args',
            'arguments' => [
                'skill_level' => 'advanced',
                'surface' => 'clay',
            ],
        ],
        'id' => 300,
    ];

    $response = $this->drupalPost('/_mcp', Json::encode($jsonrpc_request), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());

    // Verify response structure
    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('messages', $body['result']);

    // Verify interpolation occurred - messages should contain "advanced" and "clay"
    $messages_json = Json::encode($body['result']['messages']);
    $this->assertStringContainsString('advanced', $messages_json);
    $this->assertStringContainsString('clay', $messages_json);

    // Verify placeholders are replaced (no {{}} in output)
    $this->assertStringNotContainsString('{{skill_level}}', $messages_json);
    $this->assertStringNotContainsString('{{surface}}', $messages_json);
}
```

### 2. assertResourceReadViaHttp()

```php
private function assertResourceReadViaHttp(): void {
    // Enable content_entity resource plugin
    $config = \Drupal::configFactory()->getEditable('mcp_server.resource_plugins');
    $config->set('plugins', [
        ['id' => 'content_entity', 'enabled' => TRUE, 'configuration' => []],
    ])->save();

    // Use existing test node from createTestContent()
    $node_id = $this->testNodeIds[0];

    $session_id = $this->initializeMcpSession();

    $jsonrpc_request = [
        'jsonrpc' => '2.0',
        'method' => 'resources/read',
        'params' => [
            'uri' => "drupal://entity/node/{$node_id}",
        ],
        'id' => 301,
    ];

    $response = $this->drupalPost('/_mcp', Json::encode($jsonrpc_request), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());

    // Verify JSON-RPC response
    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('contents', $body['result']);
    $this->assertNotEmpty($body['result']['contents']);

    // First content should be JSON:API formatted
    $content = $body['result']['contents'][0];
    $this->assertArrayHasKey('uri', $content);
    $this->assertArrayHasKey('mimeType', $content);
    $this->assertEquals('application/vnd.api+json', $content['mimeType']);
}
```

### 3. assertHttpGetReturns405()

```php
private function assertHttpGetReturns405(): void {
    $client = $this->getHttpClient();

    $response = $client->request('GET', $this->buildUrl('/_mcp'), [
        'http_errors' => FALSE,
    ]);

    $this->assertEquals(405, $response->getStatusCode(), 'GET /_mcp should return 405 Method Not Allowed');
}
```

### 4. assertResourceTemplateCompletions()

```php
private function assertResourceTemplateCompletions(): void {
    // Enable content_entity resource plugin
    $config = \Drupal::configFactory()->getEditable('mcp_server.resource_plugins');
    $config->set('plugins', [
        ['id' => 'content_entity', 'enabled' => TRUE, 'configuration' => []],
    ])->save();

    $session_id = $this->initializeMcpSession();

    // Test completion for entity_type variable
    $jsonrpc_request = [
        'jsonrpc' => '2.0',
        'method' => 'completion/complete',
        'params' => [
            'ref' => [
                'type' => 'ref/resource',
                'uri' => 'drupal://entity/{entity_type}/{entity_id}',
            ],
            'argument' => [
                'name' => 'entity_type',
                'value' => 'no', // partial match for "node"
            ],
        ],
        'id' => 302,
    ];

    $response = $this->drupalPost('/_mcp', Json::encode($jsonrpc_request), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('completion', $body['result']);
    $this->assertArrayHasKey('values', $body['result']['completion']);
    $this->assertIsArray($body['result']['completion']['values']);
}
```

### Integration

Add calls to these helpers in `testEndToEndWorkflows()`:

```php
public function testEndToEndWorkflows(): void {
    // ... existing assertions ...

    // New protocol coverage tests
    $this->assertPromptGetWithInterpolation();
    $this->assertResourceReadViaHttp();
    $this->assertHttpGetReturns405();
    $this->assertResourceTemplateCompletions();
}
```

</details>
