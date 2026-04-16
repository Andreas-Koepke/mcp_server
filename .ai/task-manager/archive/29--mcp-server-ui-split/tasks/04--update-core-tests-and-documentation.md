---
id: 4
group: "core-cleanup"
dependencies: [2, 3]
status: "completed"
created: "2026-04-15"
skills:
  - drupal-backend
---
# Update core tests and documentation for the UI split

## Objective
Update the existing core Functional test to remove any admin-UI assertions, ensure the core test does not require `mcp_server_ui`, grant the new `access mcp server` permission to test users, and update `README.md`, `AGENTS.md`, and reference docs to reflect the split.

## Skills Required
- drupal-backend: PHPUnit BrowserTestBase patterns, Drupal documentation conventions.

## Acceptance Criteria
- [ ] Core Functional test (`McpServerFunctionalTest`) does not enable `mcp_server_ui` in its `$modules` list
- [ ] Core Functional test grants `access mcp server` to whichever test user hits `/_mcp`
- [ ] Core Functional test contains zero assertions about prompt admin routes (`/admin/config/services/mcp-server/prompts`, etc.)
- [ ] `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` passes
- [ ] `README.md` has a "Modules" section describing `mcp_server` (runtime) and `mcp_server_ui` (admin), plus the `access mcp server` grant recipe
- [ ] `AGENTS.md` architecture reference updated to mention `mcp_server_ui` submodule and that admin-form code lives under `modules/mcp_server_ui/src/Form/*`
- [ ] `references/prompts/index.md` and `references/resources/index.md` have updated namespace references (`Drupal\mcp_server_ui\Form\*` instead of `Drupal\mcp_server\Form\*`)
- [ ] `mcp_server.info.yml` does NOT have a `configure:` key (that belongs in `mcp_server_ui.info.yml`)

Use your internal Todo tool to track these and keep on track.

## Technical Requirements
- The core test must demonstrate that `mcp_server` works standalone (no UI module)
- The `/_mcp` endpoint test must explicitly grant `access mcp server` to the test role
- Documentation must call out the breaking permission change prominently

## Input Dependencies
- Task 2: classes relocated (no stale namespace references in test assertions)
- Task 3: core routes/permissions updated (test must match new permission names)

## Output Artifacts
- Updated `tests/src/Functional/McpServerFunctionalTest.php`
- Updated `README.md`, `AGENTS.md`
- Updated reference docs under `references/`
- Cleaned `mcp_server.info.yml` (remove `configure:` if present)

## Implementation Notes
<details>

### Core test updates

1. Read `tests/src/Functional/McpServerFunctionalTest.php`. Identify:
   - Whether `mcp_server_ui` is in `$modules` — remove it if so.
   - Any assertions that visit prompt admin routes or submit prompt admin forms — remove them.
   - The test user permissions — add `'access mcp server'` to ensure `/_mcp` works.
   - Any references to `'access content'` as the `/_mcp` gating permission — update to `'access mcp server'`.

2. Run `vendor/bin/phpunit web/modules/contrib/mcp_server/tests/` to confirm passing.

### Documentation updates

3. Read `README.md`. Add or update a "Modules" section:
   - `mcp_server`: Runtime module — HTTP transport at `/_mcp`, STDIO via Drush, config entities, plugin managers. No admin UI.
   - `mcp_server_ui`: Admin interface — prompt CRUD forms, resource plugin settings, server settings form. Enable for admin pages.
   - Breaking change callout: `/_mcp` now requires `access mcp server` permission (previously `access content`). Grant it to roles needing MCP endpoint access.

4. Read `AGENTS.md`. In the "Architecture Reference" section, add a note that admin-form code lives under `modules/mcp_server_ui/src/Form/*`, not `src/Form/*`. Mention the views/views_ui precedent.

5. Read `references/prompts/index.md` and `references/resources/index.md`. Update any references to `Drupal\mcp_server\Form\McpPromptConfigForm`, `Drupal\mcp_server\Form\ResourcePluginSettingsForm`, `Drupal\mcp_server\McpPromptConfigListBuilder`, or `Drupal\mcp_server\Form\PluginSelectionFormTrait` to their new `mcp_server_ui` namespaces.

6. Check `mcp_server.info.yml` for a `configure:` key. If present, remove it (the configure link belongs in `mcp_server_ui.info.yml` only).

</details>
