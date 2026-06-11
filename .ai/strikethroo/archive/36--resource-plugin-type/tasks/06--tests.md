---
id: 6
group: "tests"
dependencies: [3, 4, 5]
status: "completed"
created: "2026-04-19"
skills:
  - phpunit
  - drupal-backend
---

# Tests: Provider Registration, Access Gating, and Admin Form

## Objective

Prove the module-specific behavior introduced by plan 36: concrete resource registration, per-URI access gating in the factory-wired handler, the `ContentTypeListResource` enumeration and content output, and the new admin form's save round-trip. Do not test framework or SDK behavior.

## Skills Required

- `phpunit` — Drupal `KernelTestBase`, `BrowserTestBase`, test module setup.
- `drupal-backend` — Test-only plugin authoring, module install config.

## Acceptance Criteria

- [ ] Kernel test `tests/src/Kernel/Plugin/ResourceProviderRegistrationTest.php` exists and covers:
  - A test-only provider plugin enabled via runtime config appears as a concrete resource in the built `Mcp\Server` resource registry with its advertised URI, name, and mimeType.
  - Calling the registered handler returns the content produced by the plugin's `getResourceContent()`.
  - When the plugin's `checkAccess()` returns forbidden, calling the handler throws `McpAuthorizationDeniedException` (and does not leak content).
  - When `getResourceContent()` returns `NULL`, the handler throws a `\RuntimeException` containing "Resource not found".
- [ ] Test-only provider plugin `tests/modules/mcp_server_test/src/Plugin/ResourceProvider/TestResourceProvider.php` exists, using the `#[ResourceProvider]` attribute, returning a deterministic URI and content, and honoring a configuration flag that makes `checkAccess()` return forbidden.
- [ ] `tests/modules/mcp_server_test/config/schema/mcp_server_test.schema.yml` has an `mcp_server.resource_provider.test_resource` mapping entry if the test plugin carries per-plugin config.
- [ ] Kernel test `modules/mcp_server_examples/tests/src/Kernel/ContentTypeListResourceTest.php` asserts:
  - `getResources()` returns exactly one entry with the expected URI and mimeType.
  - With two defined node types, `getResourceContent('drupal://content-types')` returns a parseable JSON body containing both bundle IDs.
  - `getResourceContent('drupal://something-else')` returns `NULL`.
  - `checkAccess()` for the known URI returns `AccessResult::allowed()` for a user with `access content` and `AccessResult::forbidden()` for a user without it.
- [ ] The existing single `McpServerUiTest` functional test gains a **helper method** (called from the one allowed test method) that logs in as an admin, visits `/admin/config/services/mcp-server/resource-providers`, toggles a plugin's enabled checkbox, saves the form, and asserts `mcp_server.resource_providers:plugins` persists with the toggle applied. No new functional class is created.
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/ web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/` passes.
- [ ] `phpcs` and `phpstan` pass on all new test files.

## Technical Requirements

- Respect the module's testing philosophy: **one** Functional and **one** FunctionalJavaScript test per module, **one** test method per functional class, use helpers. See `AGENTS.md`.
- Do not mock the factory or plugin manager — use the real container.
- Kernel test modules enabled: `system`, `user`, `mcp_server`, `mcp_server_test`. Add `node` only for the examples test.
- Prefer introspecting the built `Mcp\Server` via a reflection on the resource registry it exposes, rather than hitting the HTTP transport. If the SDK exposes a public accessor (read `vendor/mcp/sdk/src/Server.php` and `Builder.php` first), use it. Otherwise, invoke the handler captured via reflection.

## Meaningful Test Strategy Guidelines

Your critical mantra for test generation is: "write a few tests, mostly integration".

**Definition of "Meaningful Tests":**
Tests that verify custom business logic, critical paths, and edge cases specific to the application. Focus on testing YOUR code, not the framework or library functionality.

**When TO Write Tests:**
- Custom business logic and algorithms
- Critical user workflows and data transformations
- Edge cases and error conditions for core functionality
- Integration points between different system components
- Complex validation logic or calculations

**When NOT to Write Tests:**
- Third-party library functionality (already tested upstream)
- Framework features (React hooks, Express middleware, etc.)
- Simple CRUD operations without custom logic
- Getter/setter methods or basic property access
- Configuration files or static data
- Obvious functionality that would break immediately if incorrect

**Test Task Creation Rules:**
- Combine related test scenarios into single tasks (e.g., "Test user authentication flow" not separate tasks for login, logout, validation)
- Focus on integration and critical path testing over unit test coverage
- Avoid creating separate tasks for testing each CRUD operation individually
- Question whether simple functions need dedicated test tasks

## Input Dependencies

- Task 03 (factory wiring in place so kernel test can inspect built server).
- Task 04 (admin form exists so functional helper can submit it).
- Task 05 (`ContentTypeListResource` exists for the examples kernel test).

## Output Artifacts

- `tests/src/Kernel/Plugin/ResourceProviderRegistrationTest.php`
- `tests/modules/mcp_server_test/src/Plugin/ResourceProvider/TestResourceProvider.php`
- Optional: updated `tests/modules/mcp_server_test/config/schema/mcp_server_test.schema.yml`.
- `modules/mcp_server_examples/tests/src/Kernel/ContentTypeListResourceTest.php`
- Updated `modules/mcp_server_ui/tests/src/Functional/McpServerUiTest.php` (new helper, same single test method).

## Implementation Notes

<details>

**Kernel registration test** — seed config at runtime using `$this->config('mcp_server.resource_providers')->set('plugins', [...])->save()` rather than relying on install config so individual scenarios can toggle the `enabled` flag and the forbidden flag. Fetch the built server via `\Drupal::service('mcp_server.server')` (shared: false, so each call is a fresh build).

To assert on registered resources, read `vendor/mcp/sdk/src/Server.php` first. The Server likely exposes its registered resources through an internal collection; if there is no public accessor, call `\ReflectionProperty` on the Server. If that is too brittle, invoke the transport directly by constructing a `resources/list` JSON-RPC request envelope and asserting on the response — the existing `tests/src/Functional/McpServerFunctionalTest.php` already does this and can serve as reference.

**Test-only plugin** — keep it minimal:

```php
#[ResourceProvider(
  id: 'test_resource',
  label: new TranslatableMarkup('Test Resource'),
  description: new TranslatableMarkup('A fixed test resource used by ResourceProviderRegistrationTest.'),
)]
final class TestResourceProvider extends ResourceProviderBase {
  public function getResources(): array { return [['uri' => 'test://hello', 'name' => 'Hello', 'mimeType' => 'application/json']]; }
  public function getResourceContent(string $uri): ?array {
    return $uri === 'test://hello'
      ? ['uri' => $uri, 'mimeType' => 'application/json', 'text' => '{"hello":"world"}']
      : NULL;
  }
  public function checkAccess(string $uri, AccountInterface $account): AccessResultInterface {
    return !empty($this->configuration['forbid']) ? AccessResult::forbidden() : AccessResult::allowed();
  }
}
```

**Functional helper** — in `modules/mcp_server_ui/tests/src/Functional/McpServerUiTest.php`, after reading the existing class, add a new **private** method like `assertResourceProviderSettingsForm()` and call it from the existing single test method. Ensure the `mcp_server_examples` module is enabled in the test module list so `content_type_list` is discoverable. Use `$this->drupalGet('/admin/config/services/mcp-server/resource-providers')`, submit the form with `$this->submitForm([...], 'Save configuration')`, then `$this->config('mcp_server.resource_providers')->get('plugins')` and assert the expected shape.

**Verification:**
```bash
cd /var/www/html && vendor/bin/phpunit web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/ web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/
cd /var/www/html && vendor/bin/phpcs --standard=Drupal,DrupalPractice web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/ web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/
cd /var/www/html && vendor/bin/phpstan analyse web/modules/contrib/mcp_server/tests/ web/modules/contrib/mcp_server/modules/mcp_server_examples/tests/ web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/
```

</details>
