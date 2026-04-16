---
id: 5
group: "testing"
dependencies:
  - 3
  - 4
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
  - unit-testing
---
# Test Coverage for mcp_server_oauth

## Objective
Provide meaningful test coverage for the `mcp_server_oauth` submodule: one Functional test class (single test method with helpers) covering the authorization subscriber, route alteration, and third-party settings persistence; plus relocate the existing `OAuthScopeDiscoveryServiceTest` unit test.

## Skills Required
- drupal-backend: Drupal Functional testing, module enable/disable in tests, config export assertions.
- unit-testing: PHPUnit, kernel/unit test patterns.

## Acceptance Criteria
- [ ] One Functional test class exists under `modules/mcp_server_oauth/tests/src/Functional/` with a single `test*()` method.
- [ ] Test helpers verify: (a) tool call with missing scope returns 403, (b) tool call with correct scope returns 200, (c) disabling `mcp_server_oauth` allows cookie-auth tool call, (d) exported config without OAuth module has no `third_party_settings.mcp_server_oauth`.
- [ ] The existing `OAuthScopeDiscoveryServiceTest` (currently at `tests/src/Kernel/OAuthScopeDiscoveryServiceTest.php`) is relocated to `modules/mcp_server_oauth/tests/src/Kernel/OAuthScopeDiscoveryServiceTest.php` with updated namespace.
- [ ] All tests pass: `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_oauth/tests/`.
- [ ] Tests follow AGENTS.md rules: test module-specific logic only, not framework behavior. ONE Functional test per module, ONE test method.

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Functional test extends `BrowserTestBase`.
- `protected static $modules` explicitly lists required modules (e.g., `mcp_server`, `mcp_server_tool_bridge`, `mcp_server_oauth`, `simple_oauth`, `simple_oauth_21`).
- Must create OAuth client + token fixtures for scope testing.
- Must create an `McpToolConfig` entity with third-party settings.

## Input Dependencies
- Task 3: McpAuthorizeOAuthSubscriber and RouteSubscriber must be implemented.
- Task 4: Form alter and entity builder must be working.

## Output Artifacts
- `modules/mcp_server_oauth/tests/src/Functional/McpServerOAuthTest.php`
- `modules/mcp_server_oauth/tests/src/Kernel/OAuthScopeDiscoveryServiceTest.php` (relocated)

## Implementation Notes

<details>
<summary>Detailed guidance</summary>

### Meaningful Test Strategy Guidelines

Your critical mantra for test generation is: "write a few tests, mostly integration".

**When TO Write Tests:**
- Custom business logic: the authorization subscriber's decision logic (deny vs allow based on third-party settings)
- Critical user workflows: tool call with/without OAuth, config export behavior
- Integration points: event subscriber + route subscriber working together

**When NOT to Write Tests:**
- Drupal's config save/load mechanics
- Symfony auth plumbing
- simple_oauth token issuance flow
- Form API rendering

### Functional Test Structure

```php
final class McpServerOAuthTest extends BrowserTestBase {

  protected static $modules = [
    'mcp_server',
    'mcp_server_tool_bridge',
    'mcp_server_oauth',
    'simple_oauth',
    'simple_oauth_21',
    // ... any other required modules
  ];

  protected $defaultTheme = 'stark';

  public function testOAuthScopeEnforcement(): void {
    $this->helperSetupToolWithOAuthRequired();
    $this->helperAssertDeniedWithoutScope();
    $this->helperAssertAllowedWithScope();
    $this->helperAssertCookieAuthAfterDisable();
    $this->helperAssertConfigExportClean();
  }

  // Private helper methods for each scenario...
}
```

### Unit Test Relocation

1. Copy `tests/src/Kernel/OAuthScopeDiscoveryServiceTest.php` to `modules/mcp_server_oauth/tests/src/Kernel/OAuthScopeDiscoveryServiceTest.php`.
2. Update namespace from `Drupal\Tests\mcp_server\Kernel` to `Drupal\Tests\mcp_server_oauth\Kernel`.
3. Update any class references to use the new `Drupal\mcp_server_oauth\Service\*` namespace.
4. Delete the original file from core's test directory.

### Key Testing Considerations

- Token fixture creation: Use `simple_oauth` APIs to create a client and issue tokens with specific scopes.
- Route assertion: Verify `/_mcp` route `_auth` option includes `oauth2` when module is enabled, `cookie` only when disabled.
- The test should verify the integration boundary (event dispatched -> subscriber denies/allows) not the internal mechanics of `OAuthScopeValidator`.

</details>
