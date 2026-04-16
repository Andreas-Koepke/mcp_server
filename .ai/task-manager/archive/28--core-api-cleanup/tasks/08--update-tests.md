---
id: 8
group: "testing"
dependencies: [5, 6, 7]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - php
complexity_score: 4
complexity_notes: "Multiple test files to update, one to delete, two new kernel tests. All changes follow established patterns."
---
# Update Test Suite for Phase 1 Changes

## Objective
Delete `McpBridgeServiceTest`, create new kernel/unit tests for the event dispatch and OAuth subscriber, update existing test `$modules` arrays to explicitly declare dependencies previously inherited via `info.yml`.

## Skills Required
- drupal-backend: PHPUnit kernel/unit testing in Drupal, explicit `$modules` declaration
- php: Test assertion patterns, mock objects

## Acceptance Criteria
- [ ] `tests/src/Kernel/McpBridgeServiceTest.php` is deleted
- [ ] `tests/src/Kernel/CustomCallToolHandlerTest.php` exists — verifies: correct plugin resolution by MCP name, event dispatched exactly once before execution, `execute()` receives expected `ToolRegistration` and arguments, denial produces `McpAuthorizationDeniedException`
- [ ] `tests/src/Kernel/OAuthScopeEnforcementSubscriberTest.php` exists — ports scope-enforcement assertions from the deleted bridge test, verifies: deny on missing token (401), deny on insufficient scopes (403), allow on valid scopes, no-op when auth mode disabled
- [ ] Existing kernel tests (`McpToolConfigTest`, `OAuthScopeIntegrationTest`, `ResourceTemplateSystemTest`, `ToolAuthorizationMetadataTest`, `OAuthScopeDiscoveryServiceTest`) have explicit `$modules` arrays covering `jsonapi`, `tool`, `simple_oauth`, `simple_oauth_21` where needed
- [ ] Each explicit module entry has an inline comment naming the phase that removes it (e.g., `// Removable after phase 3`)
- [ ] Functional test `McpServerFunctionalTest` has `$modules` updated similarly
- [ ] No test references `McpBridgeService` or `McpResourceBridgeService`
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes all tests
- [ ] Only ONE test method per new kernel test class (use helper methods)

Use your internal Todo tool to track these and keep on track.

**Meaningful Test Strategy Guidelines:**

Your critical mantra for test generation is: "write a few tests, mostly integration".

**When TO Write Tests:**
- Custom business logic: event dispatch ordering, denial immutability, scope enforcement logic
- Critical user workflows: tool call → auth check → execution pipeline
- Integration points: subscriber + event + handler interaction

**When NOT to Write Tests:**
- Framework features (Symfony event dispatcher dispatch mechanics)
- Entity storage (Drupal's `loadByProperties` already tested upstream)
- Simple getters/setters on DTOs

## Technical Requirements
- `Drupal\KernelTests\KernelTestBase` for kernel tests
- Mock `ToolPluginManager` and `ToolPluginInterface` for handler test
- Mock `OAuthScopeValidator` for subscriber test
- The unit test for `McpAuthorizeCallEvent` is created in task 1; this task focuses on kernel/integration tests

## Input Dependencies
- Task 5: Refactored `CustomCallToolHandler`
- Task 6: Deleted bridges, updated factory/loader, updated declarations
- Task 7: `OAuthScopeEnforcementSubscriber`

## Output Artifacts
- `tests/src/Kernel/McpBridgeServiceTest.php` (deleted)
- `tests/src/Kernel/CustomCallToolHandlerTest.php` (new)
- `tests/src/Kernel/OAuthScopeEnforcementSubscriberTest.php` (new)
- Various existing test files (modified `$modules` arrays)

## Implementation Notes

<details>

### Delete McpBridgeServiceTest

Simply delete `tests/src/Kernel/McpBridgeServiceTest.php`. Before deleting, read it to identify scope-enforcement assertions that should migrate to `OAuthScopeEnforcementSubscriberTest`.

### CustomCallToolHandlerTest

```php
declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
```

Single test method (per AGENTS.md rules). Use helper methods for setup. Key assertions:

1. **Tool resolution**: Create a mock `ToolPluginManager` that returns known registrations. Feed a `CallToolRequest` with a known MCP name. Assert the correct plugin's `executeTool()` is called with the right `ToolRegistration`.

2. **Event dispatch**: Use an event subscriber in the test that records whether `McpAuthorizeCallEvent` was dispatched. Assert it fires exactly once, before `executeTool()`.

3. **Denial path**: Register a subscriber that calls `$event->deny('test', 403)`. Assert the handler throws `McpAuthorizationDeniedException` with status 403. Assert `executeTool()` is NOT called.

4. **Unknown tool**: Feed an MCP name that doesn't exist. Assert an appropriate error response.

### OAuthScopeEnforcementSubscriberTest

```php
declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel;

use Drupal\KernelTests\KernelTestBase;
```

Single test method. Use helper methods. Key assertions (ported from bridge test):

1. **Deny on missing token (401)**: Create `McpToolConfig` with auth=required and scopes. Build event with anonymous user. Assert `$event->isDenied()` and `$event->getHttpStatus() === 401`.

2. **Deny on insufficient scopes (403)**: Create event with token that has wrong scopes. Assert denied with 403.

3. **Allow on valid scopes**: Create event with token carrying required scopes. Assert NOT denied.

4. **No-op when auth disabled**: Create `McpToolConfig` with auth=disabled. Assert NOT denied regardless of token.

### $modules Updates

For each existing test, add explicit module entries. Example pattern:
```php
protected static $modules = [
  'mcp_server',
  'system',
  'user',
  // Below: explicit until submodule extraction.
  'jsonapi', // Removable after phase 5.
  'serialization', // Required by jsonapi.
  'tool', // Removable after phase 3.
  'simple_oauth', // Removable after phase 4.
  'simple_oauth_21', // Removable after phase 4.
];
```

Only add modules that the specific test actually needs. Don't blindly add all four to every test. Read each test to understand what it exercises.

### Important

- Do NOT create new functional tests (AGENTS.md rule: one functional test per module)
- Each new kernel test class gets exactly ONE test method — use private helper methods for organization
- The `McpAuthorizeCallEventTest` unit test is already created in task 1; don't duplicate it

</details>
