---
id: 4
group: "test-rescoping"
dependencies: [2, 3]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - unit-testing
complexity_score: 5
complexity_notes: "Touches multiple test files and fixtures; requires understanding which assertions test plugin-type mechanics vs example-specific behavior."
---
# Rescope Core Tests and Update Test Fixtures

## Objective
Update existing core tests and test fixtures so they no longer depend on the three moved plugins. Tests that validate plugin-type mechanics should use test-only plugins from `mcp_server_test`; tests that validate example-specific behavior belong in the examples submodule (covered by task 5).

### Meaningful Test Strategy Guidelines

**Critical mantra**: "write a few tests, mostly integration".

**When TO write tests:** Custom business logic, critical user workflows, edge cases for core functionality, integration points between system components.

**When NOT to write tests:** Third-party library functionality, framework features, simple CRUD without custom logic, getter/setter methods.

**Rules:** Combine related scenarios into single tasks. Focus on integration and critical path testing. Avoid separate tasks for each CRUD operation.

## Skills Required
- drupal-backend: Drupal kernel/functional test infrastructure, `$modules` arrays, config fixtures.
- unit-testing: PHPUnit test refactoring, assertion migration.

## Acceptance Criteria
- [ ] `ResourceTemplateSystemTest.php` is updated: either (a) `$modules` array includes `mcp_server_examples` and `jsonapi` so existing assertions keep working, or (b) assertions testing plugin-type mechanics are refactored to use a test-only resource template plugin registered in `mcp_server_test`, while example-specific assertions are removed (they'll be covered by task 5).
- [ ] `McpServerFunctionalTest.php`: any assertions referencing `entity_query`, `static_list`, or `content_entity` plugin IDs are updated — either the test now enables `mcp_server_examples`, or the assertions are replaced with test-only plugin alternatives.
- [ ] `multi_provider_prompt.yml` fixture in `mcp_server_test`: either (a) its `static_list` and `entity_query` references are replaced with test-only provider IDs registered by `mcp_server_test`, or (b) the fixture is kept and tests that install it also enable `mcp_server_examples`.
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes (all core tests green).
- [ ] No core test file imports or references any of the three moved plugin classes directly.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Follow the project's testing philosophy: test module-specific logic, not framework behavior.
- The ONE functional test rule applies — `McpServerFunctionalTest` remains the single functional test, with one test method.
- If creating test-only plugins in `mcp_server_test`, keep them minimal — just enough to satisfy the test assertions.

## Input Dependencies
- Task 2: Plugins relocated (tests must adapt to new locations).
- Task 3: Schema relocated (tests need correct schema for config to validate).

## Output Artifacts
- Updated `tests/src/Kernel/ResourceTemplateSystemTest.php`.
- Updated `tests/src/Functional/McpServerFunctionalTest.php`.
- Updated or replaced `tests/modules/mcp_server_test/config/install/mcp_server.mcp_prompt_config.multi_provider_prompt.yml`.
- Optionally: new test-only plugin(s) in `mcp_server_test/src/Plugin/` if existing assertions are refactored away from the moved plugins.

## Implementation Notes

<details>
<summary>Detailed implementation guidance</summary>

### Strategy Decision

For each test file, choose the simpler approach:

**Option A (simpler)**: Add `mcp_server_examples` to the test's `$modules` array so existing assertions keep working. This is appropriate when the test genuinely needs to exercise the example plugin behavior.

**Option B (cleaner separation)**: Refactor assertions to use test-only plugins. This is appropriate when the test is really testing plugin-type mechanics (discovery, configuration CRUD, bridge service integration) rather than the specific example implementation.

### File-by-file guidance

1. **`ResourceTemplateSystemTest.php`**:
   - Currently uses `$modules` including `jsonapi`, `serialization`, etc.
   - Tests plugin discovery, access control, JSON:API serialization, config CRUD, bridge service, end-to-end workflow.
   - **Recommended approach**: Option A — add `'mcp_server_examples'` to `$modules` since the test specifically exercises `ContentEntityResourceTemplate` behavior including JSON:API serialization. The entire test is about the content entity resource template specifically.
   - Alternative: Move this entire test class to `modules/mcp_server_examples/tests/src/Kernel/` since it's testing example plugin behavior, not core mechanics. This would be the cleanest approach.

2. **`McpServerFunctionalTest.php`**:
   - Line 958 references `'entity_query'` plugin ID.
   - **Recommended approach**: Check context around line 958. If it's testing completion provider chaining generically, create a simple test-only completion provider in `mcp_server_test` and use that instead. If it's specifically testing `entity_query` behavior, add `mcp_server_examples` to `$modules`.

3. **`multi_provider_prompt.yml`**:
   - References both `static_list` and `entity_query` completion providers.
   - **Recommended approach**: Since this fixture is testing multi-provider prompt composition (a core feature), create two minimal test-only completion providers in `mcp_server_test` and reference those instead. This keeps core tests independent of the examples submodule.
   - If creating test-only providers: register them via `mcp_server_test` module with IDs like `test_static` and `test_query`, implementing `PromptArgumentCompletionProviderInterface` with trivial `getCompletions()` methods.

4. **Other fixtures**: Search all YAML files in `tests/modules/mcp_server_test/config/install/` for references to `entity_query`, `static_list`, or `content_entity` and update any matches.

### If creating test-only completion providers

Create minimal implementations in `tests/modules/mcp_server_test/src/Plugin/PromptArgumentCompletionProvider/`:

```php
#[PromptArgumentCompletionProvider(
  id: 'test_static',
  label: new TranslatableMarkup('Test Static Provider'),
)]
final class TestStaticCompletionProvider extends PromptArgumentCompletionProviderBase {
  public function getCompletions(string $argument_value): array {
    $values = $this->configuration['values'] ?? [];
    return array_filter($values, fn($v) => str_starts_with($v, $argument_value));
  }
}
```

Add corresponding schema entries to `mcp_server_test`'s schema if needed.

</details>
