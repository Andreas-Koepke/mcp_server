---
id: 5
group: "test-rescoping"
dependencies: [2, 3]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - unit-testing
---
# Create `mcp_server_examples` Functional Test

## Objective
Create a single functional test for the `mcp_server_examples` submodule that exercises `ContentEntityResourceTemplate` end-to-end and verifies discovery of both completion providers. This test proves the examples submodule works correctly when enabled.

### Meaningful Test Strategy Guidelines

**Critical mantra**: "write a few tests, mostly integration".

**Focus**: Test the integration between the example plugins and core's plugin infrastructure. Verify that enabling `mcp_server_examples` contributes the expected plugins and that `ContentEntityResourceTemplate` produces a valid JSON:API response.

**Do NOT test**: Framework plugin discovery mechanics, JSON:API serializer internals, Drupal entity access APIs — those are framework concerns.

## Skills Required
- drupal-backend: Drupal `BrowserTestBase`, MCP JSON-RPC protocol, plugin manager APIs.
- unit-testing: PHPUnit assertions, functional test patterns.

## Acceptance Criteria
- [ ] `modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php` exists.
- [ ] Test class extends `BrowserTestBase` and enables `mcp_server`, `mcp_server_examples`, `jsonapi`, `node`, and required dependencies.
- [ ] Single test method (`testExamplesIntegration` or similar) that:
  - Verifies `ContentEntityResourceTemplate` is discovered by the resource template plugin manager.
  - Verifies `entity_query` and `static_list` are discovered by the completion provider plugin manager.
  - Creates a content node and requests its resource via MCP `resources/read` JSON-RPC, asserting a JSON:API-formatted payload in the response.
- [ ] Only ONE test method in the class (per project rules). Helper methods for setup/assertions are fine.
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/` passes.
- [ ] `vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/` passes.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Follow the ONE functional test per module rule from `AGENTS.md`.
- Use `declare(strict_types=1)` and `final` class.
- The test must be self-contained — it should not depend on `mcp_server_test` fixtures.
- Use `@group mcp_server_examples`.

## Input Dependencies
- Task 2: Plugins relocated to the submodule.
- Task 3: Config schema relocated.

## Output Artifacts
- `modules/mcp_server_examples/tests/src/Functional/McpServerExamplesFunctionalTest.php`

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Test Class Structure

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_examples\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Functional tests for MCP Server Examples submodule.
 *
 * @group mcp_server_examples
 */
final class McpServerExamplesFunctionalTest extends BrowserTestBase {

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
    'tool',
    'simple_oauth',
    'consumers',
    // ... other required modules
  ];

  protected $defaultTheme = 'stark';

  public function testExamplesIntegration(): void {
    $this->assertPluginDiscovery();
    $this->assertContentEntityResourceRoundTrip();
  }

  private function assertPluginDiscovery(): void {
    // Verify resource template plugin manager discovers content_entity.
    $rt_manager = \Drupal::service('plugin.manager.mcp_server.resource_template');
    $rt_definitions = $rt_manager->getDefinitions();
    $this->assertArrayHasKey('content_entity', $rt_definitions);

    // Verify completion provider plugin manager discovers both providers.
    $cp_manager = \Drupal::service('plugin.manager.mcp_server.prompt_argument_completion_provider');
    $cp_definitions = $cp_manager->getDefinitions();
    $this->assertArrayHasKey('entity_query', $cp_definitions);
    $this->assertArrayHasKey('static_list', $cp_definitions);
  }

  private function assertContentEntityResourceRoundTrip(): void {
    // Create a node, issue an MCP resources/read request for it,
    // and assert the response contains JSON:API-formatted data.
    // Follow the same HTTP request patterns used in McpServerFunctionalTest.
  }
}
```

### Key implementation details

1. **Plugin discovery assertions**: Use the plugin manager services directly via `\Drupal::service()`. Assert that `getDefinitions()` contains the expected plugin IDs.

2. **Content entity resource round-trip**:
   - Create a node type and a node entity.
   - Construct an MCP `resources/read` JSON-RPC request targeting `drupal://entity/node/{id}`.
   - Send it via HTTP POST to `/_mcp` (follow the same session initialization pattern as `McpServerFunctionalTest`).
   - Assert the response contains the node data in JSON:API format.

3. **Authentication**: The MCP endpoint may require OAuth. Check how `McpServerFunctionalTest` handles auth and replicate that pattern, or test with authentication disabled if simpler.

4. **Keep it focused**: This test proves the examples submodule contributes working plugins. It does NOT need to test every edge case of each plugin — that's kernel test territory (see `ResourceTemplateSystemTest` which may move to this submodule's test tree in task 4).

</details>
