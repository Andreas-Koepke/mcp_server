---
id: 2
group: "functional-tests"
dependencies: []
status: "pending"
created: "2025-12-02"
skills:
  - phpunit
  - drupal-backend
---
# Add UI and Message Type Coverage to Functional Tests

## Objective
Extend `McpServerFunctionalTest` with helper methods testing tool config CRUD workflow and message content types (image, embedded resource) via `prompts/get`.

## Skills Required
- PHPUnit functional testing for Drupal
- Understanding of Drupal config entity forms

## Acceptance Criteria
- [ ] `assertToolConfigCrudWorkflow()` helper tests full CRUD via UI (create programmatically, edit/delete via UI)
- [ ] `assertImageMessageTypeInPrompt()` helper verifies image content in prompt response
- [ ] `assertEmbeddedResourceMessageType()` helper verifies resource content in prompt response
- [ ] All helpers called from consolidated test method
- [ ] Tests pass: `vendor/bin/phpunit --filter McpServerFunctionalTest`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Add methods to existing `McpServerFunctionalTest.php`
- Use existing fixtures:
  - `serve_technique` - contains image content with base64 JPEG data
  - `tennis_resources` - contains embedded resource with URI and text
- Follow `assertPromptCrudWorkflow()` pattern for tool config testing
- Use `drupalGet()`, `submitForm()`, `clickLink()` for UI testing

## Input Dependencies
- Existing `McpServerFunctionalTest` class
- Existing test fixtures in `mcp_server_test` module
- Tool API example tool for tool config testing

## Output Artifacts
- Updated `McpServerFunctionalTest.php` with 3 new helper methods
- All tests passing

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### 1. assertToolConfigCrudWorkflow()

Follow the pattern from `assertPromptCrudWorkflow()`:

```php
private function assertToolConfigCrudWorkflow(): void {
    // Setup: Create user with required permissions
    $admin_user = $this->drupalCreateUser([
        'administer mcp tool configurations',
        'access content',
    ]);
    $this->drupalLogin($admin_user);

    // Clean up existing configs for clean state
    $storage = $this->container->get('entity_type.manager')->getStorage('mcp_tool_config');

    // List page: Navigate and verify empty or list state
    $this->drupalGet('/admin/config/services/mcp-server/tools');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('MCP Tool Configurations');

    // Create: Create entity programmatically (avoid AJAX)
    $tool = $storage->create([
        'id' => 'test_crud_tool',
        'mcp_tool_name' => 'Test CRUD Tool',
        'tool_id' => 'mcp_server_test:example',
        'status' => TRUE,
        'authentication_mode' => 'disabled',
        'scopes' => [],
    ]);
    $tool->save();

    // Read: Verify appears in list
    $this->drupalGet('/admin/config/services/mcp-server/tools');
    $this->assertSession()->pageTextContains('Test CRUD Tool');
    $this->assertSession()->pageTextContains('Enabled');

    // Update: Edit via UI
    $this->clickLink('Edit');
    $this->assertSession()->statusCodeEquals(200);

    // Change description
    $edit = [
        'description' => 'Updated description for testing',
    ];
    $this->submitForm($edit, 'Save');
    $this->assertSession()->pageTextContains('Updated MCP tool configuration');

    // Verify change persisted
    $this->container->get('cache.default')->deleteAll();
    $updated_tool = $storage->load('test_crud_tool');
    $this->assertEquals('Updated description for testing', $updated_tool->get('description'));

    // Delete: Remove via UI
    $this->drupalGet('/admin/config/services/mcp-server/tools');
    $this->clickLink('Delete');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Are you sure you want to delete');

    $this->submitForm([], 'Delete');
    $this->assertSession()->pageTextContains('has been deleted');

    // Verify gone
    $this->container->get('cache.default')->deleteAll();
    $deleted_tool = $storage->load('test_crud_tool');
    $this->assertNull($deleted_tool);

    // Permissions: Logout and verify 403
    $this->drupalLogout();
    $this->drupalGet('/admin/config/services/mcp-server/tools');
    $this->assertSession()->statusCodeEquals(403);
}
```

### 2. assertImageMessageTypeInPrompt()

```php
private function assertImageMessageTypeInPrompt(): void {
    $session_id = $this->initializeMcpSession();

    // Use serve_technique fixture which has image content
    $jsonrpc_request = [
        'jsonrpc' => '2.0',
        'method' => 'prompts/get',
        'params' => [
            'name' => 'serve_technique',
            'arguments' => [],
        ],
        'id' => 310,
    ];

    $response = $this->drupalPost('/_mcp', Json::encode($jsonrpc_request), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('messages', $body['result']);

    // Find image content in messages
    $found_image = FALSE;
    foreach ($body['result']['messages'] as $message) {
        if (isset($message['content'])) {
            foreach ($message['content'] as $content) {
                if (isset($content['type']) && $content['type'] === 'image') {
                    $found_image = TRUE;
                    $this->assertArrayHasKey('mimeType', $content);
                    $this->assertEquals('image/jpeg', $content['mimeType']);
                    $this->assertArrayHasKey('data', $content);
                    // Verify base64 data is present
                    $this->assertNotEmpty($content['data']);
                    break 2;
                }
            }
        }
    }

    $this->assertTrue($found_image, 'Image content type should be present in serve_technique prompt');
}
```

### 3. assertEmbeddedResourceMessageType()

```php
private function assertEmbeddedResourceMessageType(): void {
    $session_id = $this->initializeMcpSession();

    // Use tennis_resources fixture which has embedded resource content
    $jsonrpc_request = [
        'jsonrpc' => '2.0',
        'method' => 'prompts/get',
        'params' => [
            'name' => 'tennis_resources',
            'arguments' => [
                'topic' => 'strategy',
            ],
        ],
        'id' => 311,
    ];

    $response = $this->drupalPost('/_mcp', Json::encode($jsonrpc_request), [
        'Content-Type' => 'application/json',
        'Mcp-Session-Id' => $session_id,
    ]);

    $this->assertEquals(200, $response->getStatusCode());
    $body = Json::decode($response->getBody()->getContents());

    $this->assertArrayHasKey('result', $body);
    $this->assertArrayHasKey('messages', $body['result']);

    // Find resource content in messages
    $found_resource = FALSE;
    foreach ($body['result']['messages'] as $message) {
        if (isset($message['content'])) {
            foreach ($message['content'] as $content) {
                if (isset($content['type']) && $content['type'] === 'resource') {
                    $found_resource = TRUE;
                    $this->assertArrayHasKey('resource', $content);
                    $this->assertArrayHasKey('uri', $content['resource']);
                    $this->assertArrayHasKey('mimeType', $content['resource']);
                    break 2;
                }
            }
        }
    }

    $this->assertTrue($found_resource, 'Resource content type should be present in tennis_resources prompt');
}
```

### Integration

Add a new consolidated test method or add to existing:

```php
public function testEndToEndWorkflows(): void {
    // ... existing assertions ...

    // UI and message type tests
    $this->assertToolConfigCrudWorkflow();
    $this->assertImageMessageTypeInPrompt();
    $this->assertEmbeddedResourceMessageType();
}
```

</details>
