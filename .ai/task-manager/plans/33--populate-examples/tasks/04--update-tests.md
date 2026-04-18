---
id: 4
group: "testing"
dependencies: [1, 2, 3]
status: "completed"
created: "2026-04-18"
skills:
  - drupal-backend
  - php
---
# Update functional tests for new examples

## Objective
Update `McpServerFunctionalTest` and `McpServerExamplesFunctionalTest` to exercise the new tool plugins, prompt configs, and resource template config shipped by `mcp_server_examples`.

## Skills Required
- drupal-backend: Drupal functional testing, module installation in tests
- php: PHPUnit assertions, BrowserTestBase patterns

## Acceptance Criteria
- [ ] `McpServerFunctionalTest` installs `mcp_server_examples` instead of `mcp_server_tool_bridge` + `mcp_server_test`
- [ ] `McpServerFunctionalTest` asserts the echo tool is discoverable (replaces sampling tool assertion)
- [ ] `McpServerFunctionalTest` changes completion provider ID from `test_query` to `entity_query`
- [ ] `McpServerExamplesFunctionalTest` removes manual `mcp_server.resource_plugins` config setup
- [ ] `McpServerExamplesFunctionalTest` adds prompt and tool assertions
- [ ] Full test suite passes: `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`
- [ ] Linting passes: `phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/`
- [ ] Static analysis passes: `phpstan analyse web/modules/contrib/mcp_server/`

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- PHPUnit with Drupal BrowserTestBase
- MCP JSON-RPC protocol for assertions
- Drupal config entity system

## Input Dependencies
- Task 1: Tool plugins must exist for test assertions
- Task 2: Config files must be in place for install-time assertions
- Task 3: Test module cleanup must be done so old configs don't interfere

## Output Artifacts
- Updated `tests/src/Functional/McpServerFunctionalTest.php`
- Updated `modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### McpServerFunctionalTest changes

**File**: `tests/src/Functional/McpServerFunctionalTest.php`

#### 1. Change module installation in setUp()

Current:
```php
$this->container->get('module_installer')
  ->install(['mcp_server', 'mcp_server_tool_bridge', 'mcp_server_test']);
```

Replace with:
```php
$this->container->get('module_installer')
  ->install(['mcp_server', 'mcp_server_examples']);
```

Also add `'jsonapi'` and `'serialization'` to `$modules` if not already present (needed by `mcp_server_examples`).

#### 2. Rename assertSamplingToolIsDiscoverable() -> assertExampleToolIsDiscoverable()

The sampling test tool comes from `mcp_server_test` which is no longer installed. Instead, assert the echo tool from `mcp_server_examples`:

```php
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
```

Note: `ToolPluginBase::getRegistrations()` formats the MCP tool name as `pluginId:toolId`. For EchoTool with plugin id `echo` and tool id `echo`, the name will be `echo:echo`.

#### 3. Update testEndToEndWorkflows()

Replace `$this->assertSamplingToolIsDiscoverable()` with `$this->assertExampleToolIsDiscoverable()`.

#### 4. Update assertEntityQueryCompletionProvider()

Change `'test_query'` to `'entity_query'`:
```php
$provider = \Drupal::service('plugin.manager.mcp_server.prompt_argument_completion_provider')
  ->createInstance('entity_query', [
    'entity_type' => 'node',
    'bundle' => 'article',
  ]);
```

Also add the `'access mcp server tools'` permission to anonymous role if the tools/list endpoint requires it.

### McpServerExamplesFunctionalTest changes

**File**: `modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php`

#### 1. Remove manual resource config from setUp()

Delete the `$this->config('mcp_server.resource_plugins')->set(...)->save()` block from setUp(). This config now ships via `config/install/mcp_server.resource_plugins.yml`.

#### 2. Add prompt permission

Add `'access mcp server prompts'` to the anonymous role permissions in setUp():
```php
user_role_grant_permissions('anonymous', [
  'access content',
  'access mcp server',
  'access mcp server resources',
  'access mcp server prompts',
  'access mcp server tools',
]);
```

#### 3. Add prompt assertion helper

```php
private function assertPromptsAvailable(): void {
  $session_id = $this->initializeMcpSession();
  $body = $this->callMcp('prompts/list', [], 300, $session_id);

  $this->assertArrayHasKey('result', $body);
  $this->assertArrayHasKey('prompts', $body['result']);
  $this->assertNotEmpty($body['result']['prompts']);
}
```

#### 4. Add tool assertion helper

```php
private function assertToolsAvailable(): void {
  $session_id = $this->initializeMcpSession();
  $body = $this->callMcp('tools/list', [], 400, $session_id);

  $this->assertArrayHasKey('result', $body);
  $this->assertArrayHasKey('tools', $body['result']);

  $tool_names = array_column($body['result']['tools'], 'name');
  $this->assertContains('echo:echo', $tool_names);
  $this->assertContains('content_lookup:content_lookup', $tool_names);
}
```

#### 5. Update testExamplesIntegration()

Add calls to the new helpers:
```php
public function testExamplesIntegration(): void {
  $this->assertPluginDiscovery();
  $this->assertPromptsAvailable();
  $this->assertToolsAvailable();
  $this->assertContentEntityResourceRoundTrip();
}
```

### Final validation

After all changes, run the full test suite:
```bash
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_tool_bridge/tests/ web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/
```

Run linting:
```bash
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/
```

Run static analysis:
```bash
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/
```

</details>
