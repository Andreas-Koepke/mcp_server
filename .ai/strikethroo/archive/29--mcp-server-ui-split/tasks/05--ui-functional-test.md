---
id: 5
group: "testing"
dependencies: [2, 3]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Create mcp_server_ui Functional test

## Objective
Create a single Functional test class for the `mcp_server_ui` submodule that covers prompt CRUD via admin forms and server settings form submission, following the AGENTS.md rule of exactly one Functional test class with one test method per module.

## Skills Required
- drupal-backend: PHPUnit BrowserTestBase, Drupal Functional test patterns, form submission testing.

## Acceptance Criteria
- [ ] `modules/mcp_server_ui/tests/src/Functional/McpServerUiTest.php` exists
- [ ] Test class has exactly ONE test method
- [ ] Test method covers: creating a prompt config via admin form, editing it, deleting it, and submitting the settings form with changed values that persist
- [ ] Test enables `mcp_server_ui` module (which pulls in `mcp_server` via dependency)
- [ ] Test user has appropriate admin permissions (`administer mcp prompt configurations`, `administer mcp server`)
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/` passes

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- Extends `Drupal\Tests\BrowserTestBase`
- `$modules = ['mcp_server_ui']` (or includes `mcp_server` explicitly if needed)
- Single test method using helper methods for each scenario (prompt create, edit, delete, settings form)
- Must not test framework behavior — focus on verifying that the forms work and config persists
- Follow Drupal coding standards

### Meaningful Test Strategy Guidelines

**IMPORTANT**: Your critical mantra for test generation is: "write a few tests, mostly integration".

**When TO Write Tests:**
- Custom business logic and algorithms
- Critical user workflows and data transformations
- Edge cases and error conditions for core functionality
- Integration points between different system components

**When NOT to Write Tests:**
- Third-party library functionality (already tested upstream)
- Framework features (React hooks, Express middleware, etc.)
- Simple CRUD operations without custom logic
- Getter/setter methods or basic property access

Focus on verifying that the admin forms render, submit, and persist configuration correctly — that's the module's unique value.

## Input Dependencies
- Task 2: PHP classes must be in `mcp_server_ui` (forms and list builder)
- Task 3: routes and permissions must be configured

## Output Artifacts
- `modules/mcp_server_ui/tests/src/Functional/McpServerUiTest.php`

## Implementation Notes
<details>

1. Create `modules/mcp_server_ui/tests/src/Functional/McpServerUiTest.php`:
   ```php
   <?php

   declare(strict_types=1);

   namespace Drupal\Tests\mcp_server_ui\Functional;

   use Drupal\Tests\BrowserTestBase;

   /**
    * Tests the MCP Server UI admin interface.
    *
    * @group mcp_server_ui
    */
   final class McpServerUiTest extends BrowserTestBase {

     protected static $modules = ['mcp_server_ui'];
     protected $defaultTheme = 'stark';

     public function testAdminInterface(): void {
       // Create admin user with required permissions.
       // Use helper methods for each scenario.
       $this->helperTestPromptCrud();
       $this->helperTestSettingsForm();
     }

     private function helperTestPromptCrud(): void {
       // Navigate to prompt collection page, verify it renders.
       // Submit add form with valid data, verify entity created.
       // Submit edit form with changed data, verify entity updated.
       // Submit delete form, verify entity removed.
     }

     private function helperTestSettingsForm(): void {
       // Navigate to /admin/config/services/mcp-server/settings.
       // Verify form renders with default values.
       // Submit with changed values.
       // Re-load page and verify values persisted.
       // Optionally verify via config API: \Drupal::config('mcp_server.settings')->get('server_name')
     }

   }
   ```

2. The test user needs permissions: `administer mcp prompt configurations`, `administer mcp server`, and `access administration pages`.

3. For prompt CRUD:
   - Visit the collection page at `/admin/config/services/mcp-server/prompts`
   - Visit the add form, fill in required fields (check `McpPromptConfigForm` for field names), submit
   - Visit the edit form for the created entity, change a field, submit
   - Visit the delete form, confirm deletion
   - Verify the entity no longer appears on the collection page

4. For settings form:
   - Visit `/admin/config/services/mcp-server/settings`
   - Assert default values are present in form fields
   - Change `server_name` to a test value, submit
   - Assert status message appears
   - Reload and assert the new value persists

5. Run `vendor/bin/phpunit web/modules/contrib/mcp_server/modules/mcp_server_ui/tests/` to validate.

</details>
